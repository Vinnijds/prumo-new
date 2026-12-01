<?php

namespace Tests\Feature\Solar;

use App\Models\Business;
use App\Models\ServiceRequestInterest;
use App\Models\Visit;

/**
 * Profissional pede a atribuição de serviços sem profissional; só o admin efetiva (ao agendar a visita).
 */
class AssignmentInterestTest extends FieldServiceTestCase
{
    private function interest($user, $request)
    {
        return $this->actingAs($user)->post(route('app.open_requests.interest', $request));
    }

    private function interests(): \Illuminate\Support\Collection
    {
        return ServiceRequestInterest::withoutGlobalScopes()->orderBy('id')->get();
    }

    public function test_installer_sees_open_requests_without_customer_data_and_asks_for_them()
    {
        [$request] = $this->submitRequest();

        $this->actingAs($this->installer)->get(route('app.open_requests.index'))->assertOk()
            ->assertSee('Instalação de painéis')->assertSee('Bela Vista')
            ->assertDontSee('Avenida Paulista')->assertDontSee('Cliente Solar')->assertDontSee('99999-0000');

        $this->interest($this->installer, $request)->assertSessionHasNoErrors();
        $this->interest($this->installer, $request)->assertSessionHasErrors('interest'); // repetido
        $this->interest($this->otherInstaller, $request)->assertSessionHasNoErrors();

        // Pedir não atribui nada
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());
        $this->assertSame([ServiceRequestInterest::PENDING, ServiceRequestInterest::PENDING], $this->interests()->pluck('status')->all());

        $this->actingAs($this->installer)->get(route('app.open_requests.index'))->assertSee('Aguardando liberação da empresa')->assertSee('Retirar pedido');
        // O admin vê os pedidos e pode liberar mesmo antes de aceitar (liberar aceita)
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))->assertSee('Liberar para ' . $this->installer->name)->assertSee('Liberar para ' . $this->otherInstaller->name);
    }

    public function test_admin_sees_requests_from_the_list_and_releases_without_opening()
    {
        [$request] = $this->submitRequest();
        $this->interest($this->installer, $request);

        $this->actingAs($this->admin)->get(route('admin.service_requests.index'))->assertOk()
            ->assertSee('Clique no nome para liberar')->assertSee('Liberar para ' . $this->installer->name)
            ->assertSee(route('admin.service_requests.release', [$request, $this->interests()->sole()]), false)
            ->assertSee('aguardando liberação');
        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('pediu');

        $this->actingAs($this->admin)->from(route('admin.service_requests.index'))
            ->post(route('admin.service_requests.release', [$request, $this->interests()->sole()]))
            ->assertRedirect(route('admin.service_requests.index'))->assertSessionHasNoErrors();
        $this->assertSame(ServiceRequestInterest::ASSIGNED, $this->interests()->sole()->status);

        // Liberado: o sinal some da lista
        $this->actingAs($this->admin)->get(route('admin.service_requests.index', ['situacao' => 'accepted']))->assertDontSee('Clique no nome para liberar');
    }

    public function test_admin_releases_to_one_requester_who_then_picks_the_day()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->interest($this->installer, $request);
        $this->interest($this->otherInstaller, $request);

        $marina = $this->interests()->firstWhere('professional_id', $this->otherInstaller->id);
        $this->actingAs($this->admin)->post(route('admin.service_requests.release', [$request, $marina]))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))->assertSee('Liberada para')->assertSee('aguardando ele escolher o dia');

        // Liberada: aparece na agenda dela para escolher o dia; o admin não marca o dia
        $this->actingAs($this->otherInstaller)->get(route('app.visits.index'))->assertSee('Liberados para você: escolha o dia');
        $this->actingAs($this->otherInstaller)->get(route('app.installer_schedule.create', $request))->assertOk()->assertSee('Marcar o dia');
        $this->actingAs($this->otherInstaller)->post(route('app.installer_schedule.store', $request), ['date' => '2026-11-03', 'kind' => 'service'])->assertSessionHasNoErrors();
        $this->assertSame($this->otherInstaller->id, Visit::withoutGlobalScopes()->sole()->professional_id);

        $statuses = $this->interests()->pluck('status', 'professional_id');
        $this->assertSame(ServiceRequestInterest::ASSIGNED, $statuses[$this->otherInstaller->id]);
        $this->assertSame(ServiceRequestInterest::DECLINED, $statuses[$this->installer->id]);

        // Já atribuída: some da lista e não aceita novo pedido; não vai para um segundo instalador ao mesmo tempo
        $this->actingAs($this->installer)->get(route('app.open_requests.index'))->assertSee('Liberada para outro profissional');
        $this->interest($this->installer, $request)->assertSessionHasErrors('interest');
        $this->actingAs($this->installer)->post(route('app.installer_schedule.store', $request), ['date' => '2026-11-10', 'kind' => 'service'])->assertForbidden();
        $this->actingAs($this->installer)->get(route('app.installer_schedule.create', $request))->assertForbidden();
    }

    public function test_only_active_installers_of_the_business_can_ask_and_withdraw_only_their_own()
    {
        [$request] = $this->submitRequest();
        $this->interest($this->installer, $request);

        $this->actingAs($this->otherInstaller)->delete(route('app.open_requests.withdraw', $request));
        $this->assertSame(1, $this->interests()->count()); // não apaga o pedido do outro

        $this->actingAs($this->installer)->delete(route('app.open_requests.withdraw', $request))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->interests()->count());

        $outsider = $this->staff('professional', Business::factory()->create(['slug' => 'outra']));
        $this->interest($outsider, $request)->assertRedirect(route('app.professional.login.page')); // conta de outra empresa: desconectada

        $this->otherInstaller->update(['status' => 'inactive']);
        $this->interest($this->otherInstaller->fresh(), $request)->assertForbidden();
        $this->assertSame(0, $this->interests()->count());

        // O cliente não acessa a lista de serviços
        $this->actingAs($this->customer)->get(route('app.open_requests.index'))->assertRedirect(route('app.professional.login.page'));
    }

    public function test_fuel_estimate_for_services_to_take_and_taken_without_revealing_the_address()
    {
        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response([['lat' => '-23.5632', 'lon' => '-46.6544']])]);
        $this->installer->forceFill(['vehicle_km_per_liter' => 10, 'fuel_price_per_liter' => 6])->save();
        [$request] = $this->submitRequest();
        \Illuminate\Support\Sleep::fake();
        $this->artisan('locations:geocode'); // posição do endereço buscada em segundo plano
        $estimate = fn ($user) => $this->actingAs($user)->getJson(route('app.travel.estimate_request', $request) . '?lat=-23.55&lng=-46.63');

        // A pegar: qualquer instalador ativo calcula; a resposta não traz o endereço nem as coordenadas
        $estimate($this->installer)->assertOk()->assertJsonStructure(['one_way' => ['km', 'liters', 'cost'], 'round_trip'])
            ->assertJson(['straight_line' => true])->assertDontSee('-23.5632')->assertDontSee('Paulista');
        $this->actingAs($this->installer)->get(route('app.open_requests.index'))->assertSee(route('app.travel.estimate_request', $request), false)->assertSee('Deslocamento');

        // Já pega pelo Carlos: ele continua calculando; a Marina (sem pedido nem visita) não
        $this->interest($this->installer, $request);
        $this->accept($request);
        $this->schedule($request, $this->installer)->assertSessionHasNoErrors();
        $estimate($this->installer)->assertOk();
        $estimate($this->otherInstaller)->assertForbidden();
        $this->actingAs($this->installer)->get(route('app.open_requests.index'))->assertSee('Liberada para você')->assertSee(route('app.travel.estimate_request', $request), false);
    }
}
