<?php

namespace Tests\Feature\Solar;

use App\Enums\ServiceRequestStatus;
use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Services\VisitScheduler;
use App\Support\Company;
use Illuminate\Support\Facades\Cache;

/**
 * Agenda das visitas: conflitos, reagendamento, troca de instalador, cancelamento e execução.
 */
class VisitSchedulingTest extends FieldServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Models\Setting::put('workdays', '1,2,3,4,5'); // seg a sex
    }

    private function acceptedRequest()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);

        return $request;
    }

    private function visitOf($request): Visit
    {
        return Visit::withoutGlobalScopes()->where('service_request_id', $request->id)->latest('id')->firstOrFail();
    }

    public function test_full_day_services_never_overlap_and_shorter_ones_share_the_date_with_a_warning()
    {
        [$twoDays, $fullDay, $short, $after] = [$this->acceptedRequest(), $this->acceptedRequest(), $this->acceptedRequest(), $this->acceptedRequest()];

        // 2 dias de expediente (16h): ocupa terça e quarta
        $this->schedule($twoDays, $this->installer, '2026-11-03', minutes: 960)->assertSessionHasNoErrors();
        $this->assertSame('2026-11-03 00:00:00', $this->visitOf($twoDays)->starts_at->toDateTimeString()); // datas inteiras
        $this->assertSame('2026-11-04 23:59:59', $this->visitOf($twoDays)->ends_at->toDateTimeString());

        // Outro serviço de dia inteiro na quarta: bloqueia
        $this->schedule($fullDay, $this->installer, '2026-11-04', minutes: 480)->assertSessionHasErrors('visit');
        // Com outro instalador: pode
        $this->schedule($fullDay, $this->otherInstaller, '2026-11-04', minutes: 480)->assertSessionHasNoErrors();

        // Serviço de 2h na quarta: divide a data, com aviso (não bloqueia)
        $this->schedule($short, $this->installer, '2026-11-04', minutes: 120)->assertSessionHasNoErrors()->assertSessionHas('warning');
        $this->assertTrue($this->visitOf($short)->shares_day);

        // Depois do serviço longo: livre, sem aviso
        $this->schedule($after, $this->installer, '2026-11-05', minutes: 480)->assertSessionHasNoErrors()->assertSessionMissing('warning');
    }

    public function test_installer_changes_the_day_freeing_the_old_one_and_checking_the_new_one()
    {
        $first = $this->acceptedRequest();
        $second = $this->acceptedRequest();
        $this->schedule($first, $this->installer, '2026-11-03', minutes: 480);
        $this->schedule($second, $this->installer, '2026-11-05', minutes: 480);
        $visit = $this->visitOf($first);
        $move = fn (string $date, $user = null) => $this->actingAs($user ?? $this->installer)->put(route('app.installer_schedule.reschedule', $visit), ['date' => $date]);

        $move('2026-11-05')->assertSessionHasErrors('visit'); // em cima de outro serviço de dia inteiro
        $move('2026-11-06')->assertSessionHasNoErrors();
        $this->assertSame('2026-11-06 00:00:00', $visit->fresh()->starts_at->toDateTimeString());
        $move('2026-11-09', $this->otherInstaller)->assertForbidden(); // só o dono da visita

        // O dia antigo ficou livre
        $third = $this->acceptedRequest();
        $this->schedule($third, $this->installer, '2026-11-03', minutes: 480)->assertSessionHasNoErrors()->assertSessionMissing('warning');
    }

    public function test_admin_releases_to_one_of_the_requesters_and_can_take_it_back()
    {
        $request = $this->acceptedRequest();
        $interest = fn ($installer) => value(fn () => \App\Models\ServiceRequestInterest::create(['service_request_id' => $request->id, 'professional_id' => $installer->id, 'status' => 'pending']));
        [$carlos, $marina] = [$interest($this->installer), $interest($this->otherInstaller)];

        $this->actingAs($this->admin)->post(route('admin.service_requests.release', [$request, $marina]))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.service_requests.release', [$request, $carlos]))->assertSessionHasErrors('action'); // já liberada
        $this->actingAs($this->installer)->post(route('app.installer_schedule.store', $request), ['date' => '2026-11-03', 'kind' => 'service'])->assertForbidden();

        // Marina marca o dia; com visita marcada o admin não retira a liberação sem cancelar
        $this->actingAs($this->otherInstaller)->post(route('app.installer_schedule.store', $request), ['date' => '2026-11-03', 'kind' => 'service'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.service_requests.revoke_release', $request))->assertSessionHasErrors('action');
        $this->actingAs($this->admin)->post(route('admin.visits.cancel', $this->visitOf($request)), ['reason' => 'Troca de equipe']);

        // Retirada: o pedido do Carlos volta a aguardar e pode ser liberado
        $this->actingAs($this->admin)->post(route('admin.service_requests.revoke_release', $request))->assertSessionHasNoErrors();
        $this->assertSame('pending', $carlos->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.service_requests.release', [$request, $carlos]))->assertSessionHasNoErrors();
        $this->actingAs($this->installer)->post(route('app.installer_schedule.store', $request), ['date' => '2026-11-05', 'kind' => 'service'])->assertSessionHasNoErrors();
        $this->assertSame($this->installer->id, $this->visitOf($request)->professional_id);
    }

    public function test_cancelled_visit_frees_the_slot_and_request_returns_to_awaiting_schedule()
    {
        $request = $this->acceptedRequest();
        $this->schedule($request);
        $visit = $this->visitOf($request);

        $this->actingAs($this->admin)->post(route('admin.visits.cancel', $visit), ['reason' => 'Chuva forte'])->assertSessionHasNoErrors();

        $this->assertSame(VisitStatus::Cancelled, $visit->fresh()->status);
        $this->assertSame(ServiceRequestStatus::Accepted, $request->fresh()->status);

        // Cancelada não muda de dia, e o dia pode ser usado de novo
        $this->actingAs($this->installer)->put(route('app.installer_schedule.reschedule', $visit), ['date' => '2026-11-05'])->assertSessionHasErrors('visit');
        $this->schedule($request)->assertSessionHasNoErrors();
    }

    public function test_installer_signals_completion_and_only_the_admin_confirms_it()
    {
        $request = $this->acceptedRequest();
        $this->schedule($request);
        $visit = $this->visitOf($request);

        $this->actingAs($this->installer)->get(route('app.visits.index'))->assertOk()->assertSee('Instalação de painéis')->assertSee('Avenida Paulista');
        $this->actingAs($this->installer)->get(route('app.visits.show', $visit))->assertOk()->assertSee('Abrir no mapa');

        // Concluir antes de iniciar: transição inválida
        $this->actingAs($this->installer)->post(route('app.visits.complete', $visit))->assertSessionHasErrors('visit');

        $this->asCustomer()->get(route('app.service_requests.show', $request))->assertSee('Agendado');
        $this->actingAs($this->installer)->post(route('app.visits.start', $visit))->assertSessionHasNoErrors();
        $this->asCustomer()->get(route('app.service_requests.show', $request))->assertSee('A caminho');
        $this->actingAs($this->installer)->post(route('app.visits.arrive', $visit))->assertSessionHasNoErrors();
        $this->actingAs($this->installer)->post(route('app.visits.arrive', $visit))->assertSessionHasErrors('visit'); // só uma vez
        $this->asCustomer()->get(route('app.service_requests.show', $request))->assertSee('Em andamento')->assertSee('Profissional chegou ao local');

        $this->actingAs($this->installer)->post(route('app.visits.complete', $visit), ['notes' => 'Sistema ligado'])->assertSessionHasNoErrors();

        // Sinalizada pelo instalador: a visita terminou, mas a solicitação ainda não está concluída
        $this->assertSame(VisitStatus::Completed, $visit->fresh()->status);
        $this->assertSame(ServiceRequestStatus::Scheduled, $request->fresh()->status);
        $this->assertNull($request->fresh()->closed_at);

        // O cliente vê "Em andamento" até o admin confirmar, nunca "Concluído"
        $this->asCustomer()->get(route('app.service_requests.show', $request))
            ->assertSee('Em andamento')->assertDontSee('Concluído')->assertDontSee('Visita concluída');
        $this->asCustomer()->get(route('app.service_requests.index'))->assertSee('Em andamento')->assertDontSee('Concluído');

        // O admin vê que falta conferir e confirma
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))->assertSee('Conclusão aguardando conferência')->assertSee('Confirmar conclusão');
        $this->actingAs($this->admin)->post(route('admin.service_requests.complete', $request))->assertSessionHasNoErrors();

        $this->assertSame(ServiceRequestStatus::Completed, $request->fresh()->status);
        $this->assertNotNull($request->fresh()->closed_at);
        $this->asCustomer()->get(route('app.service_requests.show', $request))->assertSee('Concluído');
    }

    public function test_customer_status_follows_requested_scheduled_started_in_progress_completed_cancelled()
    {
        $label = fn ($request) => \App\Models\ServiceRequest::withoutGlobalScopes()->with('visits')->find($request->id)->customerStatus()->label();

        [$pending] = $this->submitRequest();
        $this->assertSame('Solicitado', $label($pending));
        $this->accept($pending);
        $this->assertSame('Solicitado', $label($pending)); // aceita, ainda sem visita

        // Serviço de 2 dias: saiu para o local = "A caminho"; chegou (ou no dia seguinte) = "Em andamento"
        $this->schedule($pending, $this->installer, '2026-11-02', minutes: 960);
        $this->assertSame('Agendado', $label($pending));
        $this->actingAs($this->installer)->post(route('app.visits.start', $this->visitOf($pending)));
        $this->assertSame('A caminho', $label($pending));
        $this->travel(1)->days();
        $this->assertSame('Em andamento', $label($pending));

        [$cancelled] = $this->submitRequest();
        $this->asCustomer()->post(route('app.service_requests.cancel', $cancelled));
        $this->assertSame('Cancelado', $label($cancelled));
    }

    public function test_installer_changes_the_completion_forecast_and_the_agenda_follows()
    {
        $request = $this->acceptedRequest();
        $other = $this->acceptedRequest();
        $this->schedule($request, $this->installer, '2026-11-03', minutes: 480);
        $visit = $this->visitOf($request);

        // Estende até quinta: vale na hora, sem aprovação
        $this->actingAs($this->installer)->post(route('app.visits.forecast', $visit), ['ends_on' => '2026-11-05'])->assertSessionHasNoErrors();
        $this->assertSame('2026-11-05 23:59:59', $visit->fresh()->ends_at->toDateTimeString());
        $this->assertSame(3, $visit->fresh()->work_days);

        // A disponibilidade já considera a nova data: quarta deixou de estar livre para serviço de dia inteiro
        $days = collect(value(fn () => app(\App\Services\VisitAvailability::class)->forProfessional($this->installer->id, 1))['days'])->keyBy('date');
        $this->assertFalse($days['2026-11-04']['available']);
        $this->assertTrue($days['2026-11-06']['available']);

        // Antes do início, dia sem expediente, visita de outro instalador: recusados
        $this->actingAs($this->installer)->post(route('app.visits.forecast', $visit), ['ends_on' => '2026-11-02'])->assertSessionHasErrors('visit');
        $this->actingAs($this->installer)->post(route('app.visits.forecast', $visit), ['ends_on' => '2026-11-07'])->assertSessionHasErrors('visit');
        $this->actingAs($this->otherInstaller)->post(route('app.visits.forecast', $visit), ['ends_on' => '2026-11-04'])->assertForbidden();
        $this->assertSame('2026-11-05 23:59:59', $visit->fresh()->ends_at->toDateTimeString());
    }

    public function test_a_request_is_never_assigned_to_two_installers_at_once()
    {
        $request = $this->acceptedRequest();
        $this->schedule($request, $this->installer, '2026-11-03', minutes: 120)->assertSessionHasNoErrors();
        $this->schedule($request, $this->otherInstaller, '2026-11-05', minutes: 120)->assertForbidden(); // não foi liberada para ela
        $this->assertSame(1, Visit::withoutGlobalScopes()->where('service_request_id', $request->id)->count());
    }

    public function test_inspection_then_installation_on_the_same_request()
    {
        $request = $this->acceptedRequest();
        $this->schedule($request, kind: 'inspection', minutes: 60);
        $inspection = $this->visitOf($request);

        $this->actingAs($this->installer)->post(route('app.visits.start', $inspection));
        $this->actingAs($this->installer)->post(route('app.visits.complete', $inspection));

        // Vistoria concluída: aguarda a próxima visita (não conclui a solicitação)
        $this->assertSame(ServiceRequestStatus::Accepted, $request->fresh()->status);

        // A mesma pessoa marca a instalação (para outra, o admin retira a liberação e libera de novo)
        $this->schedule($request, $this->installer, '2026-11-10', '08:00', 240, 'service')->assertSessionHasNoErrors();
        $this->assertSame(2, Visit::withoutGlobalScopes()->where('service_request_id', $request->id)->count());
        $this->assertSame(VisitStatus::Completed, $inspection->fresh()->status); // a visita anterior mantém o próprio estado
    }

    public function test_installer_only_sees_and_acts_on_own_visits()
    {
        $request = $this->acceptedRequest();
        $this->schedule($request, $this->installer);
        $visit = $this->visitOf($request);

        $this->actingAs($this->otherInstaller)->get(route('app.visits.index'))->assertOk()->assertDontSee('Avenida Paulista');
        $this->actingAs($this->otherInstaller)->get(route('app.visits.show', $visit))->assertForbidden();
        $this->actingAs($this->otherInstaller)->post(route('app.visits.start', $visit))->assertForbidden();
        $this->assertSame(VisitStatus::Scheduled, $visit->fresh()->status);

        // Cliente não acessa as telas do instalador; instalador não acessa o painel
        $this->actingAs($this->customer)->get(route('app.visits.show', $visit))->assertRedirect(route('app.professional.login.page'));
        $this->actingAs($this->installer)->get(route('admin.service_requests.index'))->assertRedirect('/login');
    }

    public function test_installer_must_be_active_and_from_the_same_business()
    {
        $request = $this->acceptedRequest();
        $this->otherInstaller->update(['status' => 'inactive']);

        $this->schedule($request, $this->otherInstaller)->assertForbidden(); // inativo não é liberado
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());
    }

    public function test_scheduling_waits_for_the_agenda_lock_and_never_writes_while_locked()
    {
        $request = $this->acceptedRequest();
        VisitScheduler::$lockWaitSeconds = 0;
        $lock = Cache::lock('visits:' . $this->solar->id, 30);
        $this->assertTrue($lock->get());

        $this->schedule($request)->assertSessionHasErrors('visit');
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());

        $lock->release();
        VisitScheduler::$lockWaitSeconds = 10;
        $this->schedule($request)->assertSessionHasNoErrors();
    }

    public function test_past_dates_are_refused()
    {
        $request = $this->acceptedRequest();

        $this->schedule($request, date: '2026-11-01', time: '09:00')->assertSessionHasErrors('visit');
        $this->assertSame(0, value(fn () => Visit::count()));
    }
}
