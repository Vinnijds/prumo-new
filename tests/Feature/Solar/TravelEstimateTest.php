<?php

namespace Tests\Feature\Solar;

use App\Console\Commands\GeocodeLocations;
use App\Models\ServiceLocation;
use App\Models\Visit;
use App\Services\TravelEstimate;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Calculadora de deslocamento do instalador: veículo, distância pelo provedor de rotas, litros e custo.
 */
class TravelEstimateTest extends FieldServiceTestCase
{
    private Visit $visit;

    protected function setUp(): void
    {
        parent::setUp();
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, $this->installer)->assertSessionHasNoErrors();
        $this->visit = Visit::withoutGlobalScopes()->firstOrFail();
        config(['services.routing.openrouteservice_key' => 'chave-de-teste']);
    }

    private function fakeRoutes(float $meters = 12345.0): void
    {
        Http::fake([
            'api.openrouteservice.org/geocode/*' => Http::response(['features' => [['geometry' => ['coordinates' => [-46.6544, -23.5632]]]]]),
            'api.openrouteservice.org/v2/matrix/*' => Http::response(['distances' => [[$meters / 1000]]]),
        ]);
    }

    /** A posição do endereço é buscada em segundo plano (tarefa agendada) antes do cálculo. */
    private function geocode(): void
    {
        Sleep::fake();
        $this->artisan('locations:geocode')->assertSuccessful();
    }

    private function estimate(array $query, $user = null)
    {
        $this->geocode();

        return $this->actingAs($user ?? $this->installer)->getJson(route('app.travel.estimate', $this->visit) . '?' . http_build_query($query));
    }

    public function test_formulas_for_liters_and_cost()
    {
        $this->assertSame(['km' => 100.0, 'liters' => 10.0, 'cost' => 60.0], TravelEstimate::calculate(100, 10, 6));
        $this->assertSame(['km' => 12.3, 'liters' => null, 'cost' => null], TravelEstimate::calculate(12.3, null, 6));
        $this->assertSame(['km' => 12.3, 'liters' => null, 'cost' => null], TravelEstimate::calculate(12.3, 0, 6));
    }

    public function test_vehicle_data_is_validated_and_accepts_decimal_comma()
    {
        $route = route('app.travel.vehicle');
        foreach ([['0', '6'], ['-5', '6'], ['abc', '6'], ['10', '0'], ['10', ''], ['', '6']] as [$consumption, $price]) {
            $this->actingAs($this->installer)->put($route, ['vehicle_km_per_liter' => $consumption, 'fuel_price_per_liter' => $price])->assertSessionHasErrors();
        }
        $this->assertNull($this->installer->fresh()->vehicle_km_per_liter);

        $this->actingAs($this->installer)->put($route, ['vehicle_km_per_liter' => '11,5', 'fuel_price_per_liter' => '6,29'])->assertSessionHasNoErrors();
        $this->assertEquals(11.5, (float) $this->installer->fresh()->vehicle_km_per_liter);
        $this->assertEquals(6.29, (float) $this->installer->fresh()->fuel_price_per_liter);
    }

    public function test_estimate_from_device_location_with_vehicle()
    {
        $this->fakeRoutes(23000);
        $this->installer->forceFill(['vehicle_km_per_liter' => 10, 'fuel_price_per_liter' => 6])->save();

        $this->estimate(['lat' => -23.55, 'lng' => -46.63])->assertOk()
            ->assertJson(['one_way' => ['km' => 23.0, 'liters' => 2.3, 'cost' => 13.8], 'round_trip' => ['km' => 46.0, 'liters' => 4.6, 'cost' => 27.6, 'return_km' => 23.0], 'straight_line' => false, 'display' => 'one_way'])
            ->assertJsonStructure(['attribution']);

        // O endereço do cliente ficou com as coordenadas; a chave foi no cabeçalho, nunca na URL
        $location = ServiceLocation::withoutGlobalScopes()->firstOrFail();
        $this->assertEquals(-23.5632, (float) $location->latitude);
        Http::assertSent(fn (HttpRequest $request) => $request->hasHeader('Authorization', 'chave-de-teste') && !str_contains($request->url(), 'chave-de-teste'));
    }

    public function test_map_pin_origin_and_missing_vehicle_returns_only_distance()
    {
        $this->fakeRoutes(5000);

        $this->estimate(['lat' => -8.05, 'lng' => -34.88])->assertOk()
            ->assertJson(['one_way' => ['km' => 5.0, 'liters' => null, 'cost' => null], 'round_trip' => ['km' => 10.0]]);
    }

    public function test_only_the_way_there_is_routed_and_round_trip_doubles_it()
    {
        // Uma consulta só (ida, 12 km): ida e volta = 24 km, sem segunda chamada ao provedor
        $this->fakeRoutes(12000);
        $this->installer->forceFill(['vehicle_km_per_liter' => 10, 'fuel_price_per_liter' => 5])->save();

        $this->estimate(['lat' => -23.55, 'lng' => -46.63])->assertOk()
            ->assertJson(['one_way' => ['km' => 12.0], 'round_trip' => ['km' => 24.0, 'return_km' => 12.0, 'liters' => 2.4, 'cost' => 12.0]]);
        Http::assertSentCount(2); // posição do endereço (em segundo plano) + 1 rota

        foreach (['round_trip', 'both', 'one_way'] as $display) {
            $this->actingAs($this->installer)->put(route('app.travel.display'), ['travel_display' => $display])->assertSessionHasNoErrors();
            $this->estimate(['lat' => -23.55, 'lng' => -46.63])->assertJson(['display' => $display, 'one_way' => ['km' => 12.0], 'round_trip' => ['km' => 24.0]]);
        }
        $this->actingAs($this->installer)->put(route('app.travel.display'), ['travel_display' => 'tudo'])->assertSessionHasErrors('travel_display');
        $this->actingAs($this->installer)->get(route('app.professional.profile'))->assertSee('Como ver o deslocamento')->assertSee('Ida e volta')->assertSee('Ambos');
    }

    public function test_invalid_origin_is_refused()
    {
        $this->estimate([])->assertStatus(422)->assertJsonValidationErrors(['lat', 'lng']);
        $this->estimate(['lat' => 200, 'lng' => -34.88])->assertStatus(422)->assertJsonValidationErrors('lat');
    }

    public function test_straight_line_formula()
    {
        // Marco Zero do Recife até o centro de Olinda: cerca de 6,2 km em linha reta
        $this->assertEqualsWithDelta(6.2, TravelEstimate::straightLineKm(-8.0631, -34.8711, -8.0089, -34.8553), 0.2);
        $this->assertSame(0.0, TravelEstimate::straightLineKm(-8.05, -34.88, -8.05, -34.88));
    }

    public function test_without_routing_provider_uses_straight_line_and_flags_it()
    {
        config(['services.routing.openrouteservice_key' => null]);
        // O endereço do cliente é achado no Nominatim (OpenStreetMap), sem chave
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '-23.5632', 'lon' => '-46.6544']])]);
        $this->installer->forceFill(['vehicle_km_per_liter' => 10, 'fuel_price_per_liter' => 6])->save();

        $expected = TravelEstimate::straightLineKm(-23.55, -46.63, -23.5632, -46.6544);
        $this->estimate(['lat' => -23.55, 'lng' => -46.63])->assertOk()
            ->assertJson(['straight_line' => true, 'one_way' => ['km' => $expected, 'liters' => round($expected / 10, 2)], 'round_trip' => ['km' => $expected * 2, 'return_km' => $expected]])
            ->assertJsonFragment(['attribution' => 'Distância em linha reta (aproximada): o caminho pelas ruas é maior.']);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'openrouteservice'));
        $this->assertEquals(-23.5632, (float) ServiceLocation::withoutGlobalScopes()->firstOrFail()->latitude);
    }

    public function test_provider_down_or_out_of_quota_falls_back_to_straight_line()
    {
        Http::fake([
            'api.openrouteservice.org/*' => Http::response(['error' => 'Quota exceeded'], 429),
            'nominatim.openstreetmap.org/*' => Http::response([['lat' => '-23.5632', 'lon' => '-46.6544']]),
        ]);

        $this->estimate(['lat' => -23.5, 'lng' => -46.6])->assertOk()->assertJson(['straight_line' => true]);
    }

    public function test_address_not_found_or_no_map_service()
    {
        Http::fake([
            'api.openrouteservice.org/geocode/*' => Http::response(['features' => []]),
            'nominatim.openstreetmap.org/*' => Http::response([]),
        ]);
        $this->estimate(['lat' => -8.05, 'lng' => -34.88])->assertStatus(422)->assertJsonFragment(['message' => 'Não encontramos o endereço do cliente no mapa.']);
    }

    public function test_no_map_service_answers_for_an_address_without_coordinates()
    {
        Http::fake(['*' => Http::response('erro', 500)]);
        $this->estimate(['lat' => -8.05, 'lng' => -34.88])->assertStatus(503);
    }

    public function test_all_cards_in_one_request_with_one_routing_call_and_cache_until_the_origin_changes()
    {
        Http::fake([
            'api.openrouteservice.org/geocode/*' => Http::response(['features' => [['geometry' => ['coordinates' => [-46.66, -23.56]]]]]),
            'api.openrouteservice.org/v2/matrix/*' => Http::response(['distances' => [[8.4, 3.2]]]),
        ]);
        [$open] = $this->submitRequest(['street' => 'Rua Augusta', 'number' => '500']);
        $this->geocode();
        $this->installer->forceFill(['vehicle_km_per_liter' => 10, 'fuel_price_per_liter' => 5])->save();
        $all = fn (string $origin) => $this->actingAs($this->installer)
            ->getJson(route('app.travel.estimate_all') . "?{$origin}&visits[]={$this->visit->id}&requests[]={$open->id}");

        $all('lat=-23.55&lng=-46.63')->assertOk()->assertJson(['results' => [
            'v' . $this->visit->id => ['one_way' => ['km' => 8.4], 'round_trip' => ['km' => 16.8], 'straight_line' => false],
            'r' . $open->id => ['one_way' => ['km' => 3.2, 'liters' => 0.32, 'cost' => 1.6], 'round_trip' => ['km' => 6.4]],
        ]])->assertDontSee('Augusta')
            // Pelas ruas, a linha reta vem junto como referência (pedido do cliente)
            ->assertJsonStructure(['results' => ['r' . $open->id => ['straight_km']]]);
        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'matrix') && count($request['destinations']) === 2);
        $matrixCalls = fn () => count(Http::recorded(fn (HttpRequest $request) => str_contains($request->url(), 'matrix')));
        $this->assertSame(1, $matrixCalls());

        // Reabrir a tela com a mesma partida: nada vai ao provedor
        $all('lat=-23.55&lng=-46.63')->assertOk();
        $this->assertSame(1, $matrixCalls());

        // Partida nova (o profissional atualizou a localização): uma consulta nova
        $all('lat=-23.60&lng=-46.70')->assertOk();
        $this->assertSame(2, $matrixCalls());

        // Visita de outro instalador não é calculada
        $this->actingAs($this->otherInstaller)->getJson(route('app.travel.estimate_all') . "?lat=-23.55&lng=-46.63&visits[]={$this->visit->id}")
            ->assertOk()->assertJsonPath('results.v' . $this->visit->id . '.error', 'Você não tem acesso a este serviço.');
    }

    public function test_estimate_never_waits_for_a_map_service()
    {
        // Endereço ainda sem posição: responde na hora, sem chamar nenhum serviço de mapas
        Http::fake(['*' => Http::response('não deveria ser chamado', 500)]);
        $this->actingAs($this->installer)->getJson(route('app.travel.estimate', $this->visit) . '?lat=-8.05&lng=-34.88')
            ->assertStatus(503)->assertJsonFragment(['message' => 'Localizando o endereço do cliente no mapa. Tente de novo em alguns minutos.']);
        Http::assertNothingSent();
    }

    public function test_background_search_saves_the_position_once_and_retries_only_later()
    {
        config(['services.routing.openrouteservice_key' => null]);
        Sleep::fake();
        $location = ServiceLocation::withoutGlobalScopes()->firstOrFail();

        // 1ª busca: mapa fora do ar; depois responde com a posição
        Http::fake(['nominatim.openstreetmap.org/*' => Http::sequence()
            ->push('erro', 500)
            ->push([['lat' => '-8.0476', 'lon' => '-34.8770']])
            ->push([['lat' => '-8.0500', 'lon' => '-34.8800']])]);

        // Mapa fora do ar: marca a tentativa e não insiste a cada minuto
        $this->artisan('locations:geocode')->expectsOutput('Endereços localizados: 0 de 1');
        $this->assertNotNull($location->fresh()->geocode_tried_at);
        $this->artisan('locations:geocode')->expectsOutput('Endereços localizados: 0 de 0');

        // 30 minutos depois tenta de novo e guarda; depois disso não busca mais
        $this->travel(31)->minutes();
        $this->artisan('locations:geocode')->expectsOutput('Endereços localizados: 1 de 1');
        $this->assertEquals(-8.0476, (float) $location->fresh()->latitude);
        $this->artisan('locations:geocode')->expectsOutput('Endereços localizados: 0 de 0');

        // Endereço alterado: a posição antiga deixa de valer e entra de novo na fila
        $this->assertFalse(GeocodeLocations::hasPending()); // nada pendente: o agendador não consulta o banco
        $location->fresh()->update(['number' => '999']);
        $this->assertNull($location->fresh()->latitude);
        $this->assertTrue(GeocodeLocations::hasPending());
        $this->artisan('locations:geocode')->expectsOutput('Endereços localizados: 1 de 1');
        $this->assertFalse(GeocodeLocations::hasPending());

        $this->assertTrue(collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->contains(fn ($event) => str_contains($event->command, 'locations:geocode')));
    }

    public function test_agenda_shows_the_travel_panel_and_estimate_link_per_visit()
    {
        $this->actingAs($this->installer)->get(route('app.visits.index'))->assertOk()
            ->assertSee('Deslocamento')->assertSee('Usar minha localização')->assertSee('Marcar no mapa')->assertSee(route('app.travel.estimate', $this->visit), false)
            ->assertSee('Cadastre o seu veículo no perfil')->assertSee(route('app.professional.profile'), false)
            ->assertSee('estimados');
        $this->actingAs($this->installer)->get(route('app.visits.index', ['anteriores' => 1]))->assertOk()->assertDontSee('Usar minha localização');
    }

    public function test_vehicle_lives_in_the_profile_and_saves_through_the_professional_session()
    {
        $this->actingAs($this->installer)->get(route('app.professional.profile'))->assertOk()
            ->assertSee('Seu veículo')->assertSee('Perfil e veículo')->assertSee('Minhas visitas');

        // O endereço precisa cair na sessão do profissional (era o motivo de não salvar)
        $this->assertSame('pro', \App\Support\Portal::sessionArea(\Illuminate\Http\Request::create(route('app.travel.vehicle'), 'PUT')));

        $this->actingAs($this->installer)->from(route('app.professional.profile'))
            ->put(route('app.travel.vehicle'), ['vehicle_km_per_liter' => '12', 'fuel_price_per_liter' => '5,99'])
            ->assertRedirect(route('app.professional.profile'));
        $this->actingAs($this->installer)->get(route('app.visits.index'))->assertSee('12,0 km/L')->assertSee('R$ 5,99/L');
    }

    public function test_only_the_assigned_installer_can_estimate_a_visit()
    {
        $this->fakeRoutes();
        $this->estimate(['lat' => -23.5, 'lng' => -46.6], $this->otherInstaller)->assertForbidden();
    }
}
