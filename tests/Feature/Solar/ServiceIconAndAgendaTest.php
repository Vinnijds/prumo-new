<?php

namespace Tests\Feature\Solar;

use App\Models\Service;
use App\Models\Visit;
use App\Support\CalendarStyle;

/**
 * Ícone escolhido no cadastro do serviço (aparece na Visão geral) e ordem da Agenda de visitas.
 */
class ServiceIconAndAgendaTest extends FieldServiceTestCase
{
    private function serviceData(array $overrides = []): array
    {
        return $overrides + ['name' => 'Limpeza de placas', 'price' => 150, 'duration_days' => 0];
    }

    public function test_admin_chooses_the_service_icon_and_it_shows_on_the_calendar()
    {
        $this->actingAs($this->admin)->get(route('admin.services.create'))->assertOk()->assertSee('Ícone no calendário')->assertSee('Painel solar');
        $this->assertGreaterThanOrEqual(20, count(CalendarStyle::ICON_SET));

        $this->actingAs($this->admin)->post(route('admin.services.store'), $this->serviceData(['icon' => 'cleaning']))->assertSessionHasNoErrors();
        $service = Service::withoutGlobalScopes()->where('name', 'Limpeza de placas')->firstOrFail();
        $this->assertSame('cleaning', $service->icon);

        $this->actingAs($this->admin)->post(route('admin.services.store'), $this->serviceData(['name' => 'Outro', 'icon' => 'foguete']))->assertSessionHasErrors('icon');

        // Sem escolha volta ao automático
        $this->actingAs($this->admin)->put(route('admin.services.update', $service), $this->serviceData(['icon' => '']))->assertSessionHasNoErrors();
        $this->assertNull($service->fresh()->icon);

        $this->actingAs($this->admin)->put(route('admin.services.update', $this->service), $this->serviceData(['name' => $this->service->name, 'icon' => 'panel']));
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, $this->installer, '2026-11-03', '09:00', 120);
        $this->actingAs($this->admin)->get(route('admin.overview', ['mes' => '2026-11']))->assertOk()->assertSee(CalendarStyle::ICON_SET['panel'][1], false);
    }

    public function test_visit_agenda_lists_the_latest_first()
    {
        foreach (['2026-11-03', '2026-11-05'] as $date) {
            [$request] = $this->submitRequest();
            $this->accept($request);
            $this->schedule($request, $this->installer, $date, '09:00', 120)->assertSessionHasNoErrors();
        }

        $html = $this->actingAs($this->admin)->get(route('admin.visits.index', ['de' => '2026-11-02', 'ate' => '2026-11-08']))->assertOk()->getContent();
        $later = Visit::withoutGlobalScopes()->orderByDesc('starts_at')->first();
        $earlier = Visit::withoutGlobalScopes()->orderBy('starts_at')->first();

        $this->assertLessThan(
            strpos($html, route('admin.service_requests.show', $earlier->service_request_id) . '"'),
            strpos($html, route('admin.service_requests.show', $later->service_request_id) . '"'),
        );
    }
}
