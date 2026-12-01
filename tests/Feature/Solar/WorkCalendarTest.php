<?php

namespace Tests\Feature\Solar;

use App\Models\Setting;
use App\Models\Visit;
use App\Services\WorkCalendar;
use App\Support\Company;
use Carbon\CarbonImmutable;

/**
 * Calendário só com dias: dias de trabalho da semana, serviços de N dias que pulam as folgas
 * e a agenda do instalador. "Hoje": segunda-feira 02/11/2026. Dias de trabalho: seg a sex.
 */
class WorkCalendarTest extends FieldServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        value(fn () => Setting::put('workdays', '1,2,3,4,5'));
    }

    private function calendar(): WorkCalendar
    {
        return value(fn () => new WorkCalendar());
    }

    private function lastDay(string $start, int $days): string
    {
        return value(fn () => $this->calendar()->lastDay(CarbonImmutable::parse($start), $days))->toDateString();
    }

    /** Agenda de um instalador, como a tela de escolha do dia mostra (0 dias = menos de 1 dia). */
    private function agendaOf($installer, int $days, ?int $ignore = null): array
    {
        return value(fn () => app(\App\Services\VisitAvailability::class)->forProfessional($installer->id, $days, $ignore));
    }

    public function test_services_count_working_days_and_skip_days_off()
    {
        $this->assertSame('2026-11-03', $this->lastDay('2026-11-03', 0)); // menos de 1 dia: o próprio dia
        $this->assertSame('2026-11-03', $this->lastDay('2026-11-03', 1));
        $this->assertSame('2026-11-05', $this->lastDay('2026-11-03', 3));
        $this->assertSame('2026-11-09', $this->lastDay('2026-11-06', 2)); // sexta + 1 dia: pula o fim de semana

        $calendar = $this->calendar();
        $this->assertFalse(value(fn () => $calendar->isWorkday(CarbonImmutable::parse('2026-11-07'))));
        $this->assertSame(5, value(fn () => $calendar->workDaysBetween(CarbonImmutable::parse('2026-11-03'), CarbonImmutable::parse('2026-11-09'))));
    }

    public function test_without_saved_workdays_it_uses_monday_to_friday()
    {
        Setting::where('key', 'workdays')->delete();

        $this->assertSame([1, 2, 3, 4, 5], $this->calendar()->workdays());
    }

    public function test_durations_are_only_in_days()
    {
        $this->actingAs($this->admin)->get(route('admin.services.create'))->assertOk()->assertSee('Menos de 1 dia')->assertDontSee('Horas');
        $this->actingAs($this->admin)->post(route('admin.services.store'), ['name' => 'Usina', 'price' => 0, 'duration_days' => 5])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.services.store'), ['name' => 'Limpeza', 'price' => 0, 'duration_days' => 0])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.services.store'), ['name' => 'Meio', 'price' => 0, 'duration_days' => '2.5'])->assertSessionHasErrors('duration_days');
        $this->actingAs($this->admin)->post(route('admin.services.store'), ['name' => 'Longo', 'price' => 0, 'duration_days' => 61])->assertSessionHasErrors('duration_days');

        $services = value(fn () => \App\Models\Service::whereIn('name', ['Usina', 'Limpeza'])->get()->keyBy('name'));
        $this->assertSame(5, $services['Usina']->duration_days);
        $this->assertArrayNotHasKey('duration_minutes', $services['Usina']->getAttributes()); // nada de minutos
        $this->assertNull($services['Limpeza']->duration_days);
        $this->actingAs($this->admin)->get(route('admin.services.index'))->assertOk()->assertSee('5 dias')->assertSee('menos de 1 dia');

        // Serviço de 5 dias marcado numa quinta: qui, sex, seg, ter, qua
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, date: '2026-11-05', minutes: 5 * 480)->assertSessionHasNoErrors();

        $visit = Visit::withoutGlobalScopes()->sole();
        $this->assertSame('2026-11-05 00:00:00', $visit->starts_at->toDateTimeString());
        $this->assertSame('2026-11-11 23:59:59', $visit->ends_at->toDateTimeString());
        $this->assertSame(5, $visit->work_days);
        $this->assertNull($visit->work_minutes);
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))->assertOk()->assertSee('5 dias')->assertSee('qui, 05/11 a qua, 11/11');
    }

    public function test_overview_shows_the_month_with_each_work_day_of_the_services()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, date: '2026-11-05', minutes: 5 * 480)->assertSessionHasNoErrors();

        // Outro serviço já feito pela Marina
        [$done] = $this->submitRequest(['street' => 'Rua Augusta', 'number' => '50']);
        $this->accept($done);
        $this->schedule($done, $this->otherInstaller, date: '2026-11-03', minutes: 120)->assertSessionHasNoErrors();
        $visit = Visit::withoutGlobalScopes()->where('professional_id', $this->otherInstaller->id)->sole();
        $visit->forceFill(['status' => 'completed', 'started_at' => now(), 'finished_at' => now()])->save();

        $response = $this->actingAs($this->admin)->get(route('admin.overview', ['mes' => '2026-11']))->assertOk()
            ->assertSee('Novembro de 2026')
            ->assertSee('Cliente:')->assertSee($this->customer->name)
            ->assertSee('Avenida Paulista, 1000')->assertSee('Rua Augusta, 50')
            ->assertSee('Agendado com:')->assertSee('Feito por:')
            ->assertSee('dia 3 de 5')
            ->assertSee('Carlos Instalador')->assertSee('Marina Instaladora');

        $cell = fn (string $date) => collect($response->viewData('weeks'))->flatten(1)->first(fn ($c) => $c['date']->toDateString() === $date);
        $this->assertCount(0, $cell('2026-11-08')['visits']); // domingo de folga
        $this->assertFalse($cell('2026-11-08')['open']);
        $this->assertCount(1, $cell('2026-11-09')['visits']);
        $this->assertSame(3, $cell('2026-11-09')['visits'][0]['day']);

        $colors = $response->viewData('colors');
        $this->assertNotSame($colors[$this->installer->id], $colors[$this->otherInstaller->id]);

        // Na agenda do instalador, a folga não aparece como ocupada
        $agenda = collect($this->agendaOf($this->installer, 0)['days'])->keyBy('date');
        $this->assertSame([], $agenda['2026-11-08']['occupied']);
        $this->assertNotEmpty($agenda['2026-11-09']['occupied']);
    }

    public function test_multi_day_service_blocks_the_installer_until_it_ends()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, date: '2026-11-03', minutes: 2 * 480)->assertSessionHasNoErrors();

        $visit = Visit::withoutGlobalScopes()->sole();
        $this->assertSame('2026-11-04', $visit->ends_at->toDateString());
        $this->assertSame(2, $visit->work_days);
        $this->assertTrue($visit->spansDays());

        // Quarta está ocupada para outro serviço de dia inteiro; quinta está livre
        [$other] = $this->submitRequest();
        $this->accept($other);
        $this->schedule($other, date: '2026-11-04', minutes: 480)->assertSessionHasErrors('visit');
        $this->schedule($other, date: '2026-11-05', minutes: 480)->assertSessionHasNoErrors();
    }

    public function test_days_off_are_refused()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);

        $this->schedule($request, date: '2026-11-07')->assertSessionHasErrors('visit'); // sábado
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());
    }

    public function test_installer_calendar_shows_free_and_busy_days_with_the_end_of_each_start()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, date: '2026-11-04', minutes: 480)->assertSessionHasNoErrors(); // quarta inteira

        $day = fn (array $data, string $date) => collect($data['days'])->firstWhere('date', $date);
        $twoDays = $this->agendaOf($this->installer, 2);

        // Terça + 2 dias passaria pela quarta ocupada; quarta também
        $this->assertFalse($day($twoDays, '2026-11-03')['available']);
        $this->assertFalse($day($twoDays, '2026-11-04')['available']);
        $this->assertSame(['Instalação de painéis'], $day($twoDays, '2026-11-04')['occupied']);
        $this->assertFalse($day($twoDays, '2026-11-07')['open']);

        // Quinta + 2 dias termina sexta
        $this->assertTrue($day($twoDays, '2026-11-05')['available']);
        $this->assertSame('2026-11-06', $day($twoDays, '2026-11-05')['ends_at']);
        $this->assertSame(2, $day($twoDays, '2026-11-05')['days']);

        // Menos de 1 dia: a quarta continua disponível, com aviso de que divide a data
        $short = $this->agendaOf($this->installer, 0);
        $this->assertTrue($day($short, '2026-11-04')['available']);
        $this->assertTrue($day($short, '2026-11-04')['warning']);
        $this->assertFalse($day($short, '2026-11-05')['warning']);

        // Outro instalador está livre na quarta
        $this->assertTrue($day($this->agendaOf($this->otherInstaller, 1), '2026-11-04')['available']);

        // O instalador liberado escolhe o dia na própria tela
        $this->actingAs($this->installer)->get(route('app.installer_schedule.create', $request))->assertOk()->assertSee('Dia de início')->assertSee('Duração');
        $this->actingAs($this->installer)->getJson(route('app.installer_schedule.availability', $request))->assertOk()->assertJsonPath('configured', true);
    }

    public function test_changing_the_day_ignores_the_visit_itself_and_recomputes_the_end()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, date: '2026-11-03', minutes: 2 * 480)->assertSessionHasNoErrors();
        $visit = Visit::withoutGlobalScopes()->sole();

        $this->assertTrue(collect($this->agendaOf($this->installer, 2, $visit->id)['days'])->firstWhere('date', '2026-11-03')['available']);

        // Sexta + 2 dias: termina segunda (pula o fim de semana)
        $this->actingAs($this->installer)->put(route('app.installer_schedule.reschedule', $visit), ['date' => '2026-11-06'])->assertSessionHasNoErrors();
        $this->assertSame('2026-11-09 23:59:59', $visit->fresh()->ends_at->toDateTimeString());
    }

    public function test_expediente_screen_is_only_the_workdays()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, date: '2026-11-03')->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('admin.workdays.edit'))->assertOk()
            ->assertSee('Dias de trabalho')->assertSee('Sábado')->assertDontSee('Intervalo')->assertDontSee('type="time"', false);

        $this->actingAs($this->admin)->put(route('admin.workdays.update'), ['workdays' => [1, 3, 5, 6]])->assertSessionHasNoErrors();
        $this->assertSame([1, 3, 5, 6], $this->calendar()->workdays());
        $this->actingAs($this->admin)->put(route('admin.workdays.update'), ['workdays' => []])->assertSessionHasErrors('workdays');
        $this->actingAs($this->admin)->put(route('admin.workdays.update'), ['workdays' => [9]])->assertSessionHasErrors('workdays.0');

        // Visitas já marcadas ficam como estão
        $this->assertSame(\App\Enums\VisitStatus::Scheduled, Visit::withoutGlobalScopes()->sole()->status);
    }
}
