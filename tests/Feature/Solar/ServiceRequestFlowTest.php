<?php

namespace Tests\Feature\Solar;

use App\Enums\ServiceRequestStatus;
use App\Enums\VisitStatus;
use App\Models\ServiceArea;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestEvent;
use App\Models\Visit;
use App\Support\Company;

/**
 * Fluxo da solicitação: envio pelo cliente, área de atendimento, análise e acompanhamento.
 */
class ServiceRequestFlowTest extends FieldServiceTestCase
{
    public function test_customer_requests_a_visit_without_choosing_date_and_it_does_not_take_the_agenda()
    {
        $this->asCustomer()->get(route('app.home'))->assertOk()->assertSee('Solicitar visita');
        $this->asCustomer()->get(route('app.service_requests.create'))->assertOk()->assertSee('Instalação de painéis');

        [$request] = $this->submitRequest();

        $this->assertSame(ServiceRequestStatus::Pending, $request->status);
        $this->assertSame($this->customer->id, $request->customer_id);
        $this->assertSame($this->solar->id, $request->business_id);
        $this->assertSame('Avenida Paulista', $request->location->street);
        $this->assertSame('01310-100', $request->location->postal_code);
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());

        // Após enviar, o cliente cai no acompanhamento dentro do app
        $this->asCustomer()->get(route('app.service_requests.show', $request))
            ->assertOk()->assertSee('Solicitado')->assertSee('Avenida Paulista');

        // O cliente vira cliente da empresa (aparece em Clientes do admin)
        $this->actingAs($this->admin)->get(route('admin.clientes.index'))->assertOk()->assertSee($this->customer->name);
    }

    public function test_pending_requests_do_not_block_the_installer_agenda()
    {
        [$pending] = $this->submitRequest();
        [$other] = $this->submitRequest();
        $this->accept($other);

        $this->schedule($other, $this->installer, '2026-11-03', '09:00')->assertSessionHasNoErrors();

        $this->assertSame(ServiceRequestStatus::Pending, $pending->fresh()->status);
        $this->assertSame(1, Visit::withoutGlobalScopes()->count());
    }

    public function test_out_of_area_requests_are_refused_and_no_area_means_anywhere()
    {
        // Sem área cadastrada: atende qualquer município
        $this->submitRequest(['city' => 'Recife', 'state' => 'PE']);

        value(fn () => ServiceArea::create(['city' => 'São Paulo', 'state' => 'SP']));

        $this->asCustomer()->from(route('app.service_requests.create'))->post(route('app.service_requests.store'), [
            'service_id' => $this->service->id, 'contact_name' => 'Cliente', 'contact_phone' => '11999990000',
        ] + $this->address(['city' => 'Campinas']))
            ->assertSessionHasErrors('city');
        $this->assertSame(1, ServiceRequest::withoutGlobalScopes()->count());

        // Grafia diferente (acento/maiúsculas) do mesmo município é aceita
        $this->submitRequest(['city' => 'SAO PAULO']);
        $this->assertSame(2, ServiceRequest::withoutGlobalScopes()->count());
    }

    public function test_address_is_structured_validated_and_editable()
    {
        $this->asCustomer()->from(route('app.service_requests.create'))->post(route('app.service_requests.store'), [
            'service_id' => $this->service->id, 'contact_name' => 'Cliente', 'contact_phone' => '11999990000',
        ] + $this->address(['postal_code' => '123', 'state' => 'XX', 'number' => '']))
            ->assertSessionHasErrors(['postal_code', 'state', 'number']);

        $this->assertSame(0, ServiceRequest::withoutGlobalScopes()->count());
    }

    public function test_admin_accepts_or_rejects_and_a_rejected_request_cannot_be_scheduled()
    {
        [$accepted] = $this->submitRequest();
        [$rejected] = $this->submitRequest();

        $this->accept($accepted);
        $this->actingAs($this->admin)->post(route('admin.service_requests.reject', $rejected), ['reason' => 'Fora do escopo'])->assertSessionHasNoErrors();

        $this->assertSame(ServiceRequestStatus::Accepted, $accepted->fresh()->status);
        $this->assertSame(ServiceRequestStatus::Rejected, $rejected->fresh()->status);
        $this->assertSame('Fora do escopo', $rejected->fresh()->rejection_reason);

        // Chamada direta: recusada não recebe visita nem volta a ser aceita
        $this->schedule($rejected)->assertForbidden(); // não dá para liberar uma recusada
        $this->actingAs($this->admin)->post(route('admin.service_requests.accept', $rejected))->assertSessionHasErrors('action');
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());

        // Sem liberação, o instalador não marca visita em nenhuma solicitação
        [$pending] = $this->submitRequest();
        $this->actingAs($this->installer)->post(route('app.installer_schedule.store', $pending), ['date' => '2026-11-03', 'kind' => 'service'])->assertForbidden();
    }

    public function test_schedule_marks_request_as_scheduled_and_history_is_recorded()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);

        $this->schedule($request)->assertSessionHasNoErrors();

        $request->refresh();
        $visit = $request->visits()->firstOrFail();
        $this->assertSame(ServiceRequestStatus::Scheduled, $request->status);
        // Só dias: serviço de menos de 1 dia ocupa o dia inteiro e pode dividi-lo
        $this->assertSame('2026-11-03 00:00:00', $visit->starts_at->toDateTimeString());
        $this->assertSame('2026-11-03 23:59:59', $visit->ends_at->toDateTimeString());
        $this->assertTrue($visit->shares_day);
        $this->assertSame(['requested', 'accepted', 'released', 'visit_scheduled'],
            ServiceRequestEvent::withoutGlobalScopes()->where('service_request_id', $request->id)->orderBy('id')->pluck('type')->all());

        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))
            ->assertOk()->assertSee('Visita agendada')->assertSee('Carlos Instalador');
    }

    public function test_customer_follows_the_request_in_the_app_with_visit_and_history()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request);

        $this->asCustomer()->get(route('app.service_requests.index'))
            ->assertOk()->assertSee('Em andamento')->assertSee('Instalação de painéis')->assertSee('Avenida Paulista');

        $this->asCustomer()->get(route('app.service_requests.show', $request))
            ->assertOk()->assertSee('Visita agendada')->assertSee('Carlos Instalador')->assertSee('03/11')
            ->assertSee('Solicitação enviada')->assertSee('Cancelar solicitação');

        // No perfil, o item leva à aba Solicitações
        $this->asCustomer()->get(route('app.profile'))->assertOk()
            ->assertSee(route('app.service_requests.index'))->assertSee('Minhas solicitações');
    }

    public function test_customer_cancels_in_the_app_and_active_visits_are_freed()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request);

        $this->asCustomer()->post(route('app.service_requests.cancel', $request), ['reason' => 'Mudei de ideia'])->assertSessionHasNoErrors();

        $this->assertSame(ServiceRequestStatus::Cancelled, $request->fresh()->status);
        $this->assertSame(VisitStatus::Cancelled, Visit::withoutGlobalScopes()->firstOrFail()->status);

        // O horário liberado pode ser usado por outra solicitação
        [$other] = $this->submitRequest();
        $this->accept($other);
        $this->schedule($other)->assertSessionHasNoErrors();
    }

    public function test_changing_the_customer_profile_address_does_not_change_existing_requests()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request);

        $this->asCustomer()->post(route('app.profile.update'), ['name' => $this->customer->name] + $this->address(['street' => 'Rua Nova', 'number' => '5']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Rua Nova', $this->customer->fresh()->street);
        $this->assertSame('Avenida Paulista', $request->fresh()->location->street);
    }

    public function test_customer_only_sees_and_cancels_own_requests()
    {
        [$request] = $this->submitRequest();
        $stranger = \App\Models\User::factory()->create(['role' => 'customer', 'business_id' => $this->solar->id]);

        $this->asCustomer($stranger)->get(route('app.service_requests.index'))->assertOk()->assertDontSee('Avenida Paulista');
        $this->asCustomer($stranger)->get(route('app.service_requests.show', $request))->assertForbidden();
        $this->asCustomer($stranger)->post(route('app.service_requests.cancel', $request))->assertForbidden();
        $this->assertSame(ServiceRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_service_area_by_whole_state_and_state_filter()
    {
        $this->actingAs($this->admin)->post(route('admin.service_areas.store'), ['scope' => 'city', 'state' => 'SP', 'city' => 'Campinas'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.service_areas.store'), ['scope' => 'state', 'state' => 'RJ'])->assertSessionHasNoErrors();

        // Estado inteiro: qualquer município dele; nos outros estados, só os municípios cadastrados
        $this->submitRequest(['city' => 'Niterói', 'state' => 'RJ']);
        $this->asCustomer()->post(route('app.service_requests.store'), ['service_id' => $this->service->id, 'contact_name' => 'X', 'contact_phone' => '11999990000'] + $this->address())
            ->assertSessionHasErrors('city');

        // Filtro por UF na tela; município dentro de um estado inteiro é recusado
        $this->actingAs($this->admin)->get(route('admin.service_areas.index', ['uf' => 'RJ']))->assertOk()->assertSee('Todo o estado')->assertDontSee('Remover Campinas/SP');
        $this->actingAs($this->admin)->post(route('admin.service_areas.store'), ['scope' => 'city', 'state' => 'RJ', 'city' => 'Niterói'])->assertSessionHasErrors('city');

        // Estado inteiro absorve os municípios avulsos dele
        $this->actingAs($this->admin)->post(route('admin.service_areas.store'), ['scope' => 'state', 'state' => 'SP'])->assertSessionHasNoErrors();
        $this->assertSame(['RJ' => 1, 'SP' => 1], value(fn () => ServiceArea::orderBy('state')->pluck('state')->countBy()->all()));
    }
}
