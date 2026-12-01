<?php

namespace Tests\Feature\Solar;

use App\Models\ServiceLocation;
use Illuminate\Support\Facades\Http;

/**
 * Cliente marca o ponto exato do local (localização do aparelho ou pino no mapa) ao pedir o serviço.
 */
class CustomerLocationPointTest extends FieldServiceTestCase
{
    public function test_point_marked_by_the_customer_is_saved_and_used_without_searching_the_map()
    {
        $this->asCustomer()->get(route('app.service_requests.create'))->assertOk()
            ->assertSee('Minha localização')->assertSee('Marcar no mapa')->assertSee('Digitar endereço');

        [$request] = $this->submitRequest(['latitude' => '-8.0476123', 'longitude' => '-34.8770456']);
        $location = ServiceLocation::withoutGlobalScopes()->findOrFail($request->service_location_id);
        $this->assertEquals(-8.0476123, (float) $location->latitude);
        $this->assertEquals(-34.8770456, (float) $location->longitude);

        // Já tem posição: a busca em segundo plano não chama o mapa e o cálculo do profissional sai na hora
        config(['services.routing.openrouteservice_key' => null]);
        Http::fake();
        $this->artisan('locations:geocode')->expectsOutput('Endereços localizados: 0 de 0');
        Http::assertNothingSent();
        $this->actingAs($this->installer)->getJson(route('app.travel.estimate_request', $request) . '?lat=-8.06&lng=-34.88')
            ->assertOk()->assertJson(['straight_line' => true]);
    }

    public function test_address_is_suggested_from_the_marked_point()
    {
        Http::fake(['nominatim.openstreetmap.org/reverse*' => Http::sequence()
            ->push(['address' => [
                'road' => 'Rua do Bom Jesus', 'suburb' => 'Recife', 'city' => 'Recife', 'postcode' => '50030-170',
                'ISO3166-2-lvl4' => 'BR-PE', 'country_code' => 'br',
            ]])
            ->push(['address' => ['country_code' => 'pt']])]);
        $url = route('app.service_requests.address_from_point');

        $this->asCustomer()->getJson("{$url}?lat=-8.0631&lng=-34.8711")->assertOk()->assertJson(['address' => [
            'street' => 'Rua do Bom Jesus', 'district' => 'Recife', 'city' => 'Recife', 'state' => 'PE', 'postal_code' => '50030-170', 'number' => null,
        ]]);
        $this->asCustomer()->getJson("{$url}?lat=200&lng=0")->assertStatus(422);

        // Fora do Brasil: o cliente preenche à mão
        $this->asCustomer()->getJson("{$url}?lat=38.7&lng=-9.1")->assertStatus(404);
    }

    public function test_point_is_optional_and_must_be_valid()
    {
        [$request] = $this->submitRequest();
        $this->assertNull(ServiceLocation::withoutGlobalScopes()->findOrFail($request->service_location_id)->latitude);

        $send = fn (array $point) => $this->asCustomer()->post(route('app.service_requests.store'), [
            'service_id' => $this->service->id, 'contact_name' => 'Cliente Solar', 'contact_phone' => '(11) 99999-0000',
        ] + $this->address($point));

        $send(['latitude' => '120', 'longitude' => '-34.88'])->assertSessionHasErrors('latitude');
        $send(['latitude' => '-8.05'])->assertSessionHasErrors('longitude');
        $send(['latitude' => 'abc', 'longitude' => '-34.88'])->assertSessionHasErrors('latitude');
    }
}
