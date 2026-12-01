<?php

namespace Tests\Feature\Solar;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Support\Company;

/**
 * Dias que o cliente vê ao solicitar uma visita (agenda por dias, sem horário). "Hoje": segunda 02/11/2026.
 * Expediente seg–sex 08–12 e 13–17 (jornada de 8h).
 */
class CustomerAvailabilityTest extends FieldServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Models\Setting::put('workdays', '1,2,3,4,5'); // seg a sex
    }

    private function days(): array
    {
        return array_column($this->asCustomer()->getJson(route('app.service_requests.availability', ['service_id' => $this->service->id]))->assertOk()->json('days'), 'date');
    }

    private function requestFor(array $preference)
    {
        return $this->asCustomer()->post(route('app.service_requests.store'), [
            'service_id' => $this->service->id, 'contact_name' => 'Cliente', 'contact_phone' => '(11) 99999-0000',
        ] + $preference + $this->address());
    }

    private function busyAllDay(string $date): void
    {
        foreach ([$this->installer, $this->otherInstaller] as $installer) {
            [$request] = $this->submitRequest();
            $this->accept($request);
            $this->schedule($request, $installer, $date, minutes: 480)->assertSessionHasNoErrors();
        }
    }

    public function test_only_days_are_offered_and_full_day_services_block_the_day()
    {
        $this->service->update(['duration_days' => 1]); // serviço de dia inteiro

        $this->assertContains('2026-11-03', $this->days());
        $this->assertNotContains('2026-11-07', $this->days()); // sábado sem expediente

        // Um instalador ocupado: o outro ainda atende
        [$first] = $this->submitRequest();
        $this->accept($first);
        $this->schedule($first, $this->installer, '2026-11-03', minutes: 480);
        $this->assertContains('2026-11-03', $this->days());

        // Os dois ocupados o dia inteiro: o dia some
        [$second] = $this->submitRequest();
        $this->accept($second);
        $this->schedule($second, $this->otherInstaller, '2026-11-03', minutes: 480);
        $this->assertNotContains('2026-11-03', $this->days());

        // Resposta só com datas: nada de horários nem compromissos
        $json = $this->asCustomer()->getJson(route('app.service_requests.availability', ['service_id' => $this->service->id]));
        $this->assertSame(['date', 'weekday', 'day', 'month'], array_keys($json->json('days.0')));
        $json->assertDontSee('Instalação de painéis')->assertDontSee('Carlos')->assertDontSee('occupied')->assertDontSee('slots');
    }

    public function test_services_shorter_than_a_day_can_share_a_busy_day()
    {
        $this->busyAllDay('2026-11-03');
        value(fn () => $this->service->fresh()->update(['duration_days' => null])); // menos de 1 dia

        $this->assertContains('2026-11-03', $this->days());
    }

    public function test_inactive_installers_do_not_count()
    {
        $this->service->update(['duration_days' => 1]);
        $this->otherInstaller->update(['status' => 'inactive']);
        [$first] = $this->submitRequest();
        $this->accept($first);
        $this->schedule($first, $this->installer, '2026-11-03', minutes: 480);

        $this->assertNotContains('2026-11-03', $this->days());
    }

    public function test_preferred_day_creates_a_pending_request_without_booking_the_agenda()
    {
        $this->requestFor(['preferred_from' => '2026-11-03', 'preferred_until' => '2026-11-03'])->assertSessionHasNoErrors();

        $request = ServiceRequest::withoutGlobalScopes()->latest('id')->firstOrFail();
        $this->assertSame(ServiceRequestStatus::Pending, $request->status);
        $this->assertSame('2026-11-03', $request->preferred_from->toDateString());
        $this->assertNull($request->preferred_starts_at);
        $this->assertSame(0, Visit::withoutGlobalScopes()->count());
        $this->assertContains('2026-11-03', $this->days()); // nada foi reservado

        $this->asCustomer()->get(route('app.service_requests.show', $request))->assertSee('sujeita à confirmação');
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))->assertSee('Preferência do cliente');
    }

    public function test_preferred_day_must_still_be_available()
    {
        $this->service->update(['duration_days' => 1]);
        $this->busyAllDay('2026-11-03');
        $before = ServiceRequest::withoutGlobalScopes()->count();

        $this->requestFor(['preferred_from' => '2026-11-03', 'preferred_until' => '2026-11-03'])->assertSessionHasErrors('preferred_from'); // ocupado
        $this->requestFor(['preferred_from' => '2026-11-07', 'preferred_until' => '2026-11-07'])->assertSessionHasErrors('preferred_from'); // sábado
        $this->requestFor(['preferred_from' => 'ontem', 'preferred_until' => 'ontem'])->assertSessionHasErrors('preferred_from');
        $this->assertSame($before, ServiceRequest::withoutGlobalScopes()->count());

        // Sem data: continua valendo (a empresa combina)
        $this->submitRequest();
    }

    public function test_request_form_offers_the_optional_day()
    {
        $this->asCustomer()->get(route('app.service_requests.create'))->assertOk()
            ->assertSee('Quando seria melhor?')->assertSee('A data depende da confirmação da empresa')->assertSee('Um dia')
            ->assertDontSee('preferred_starts_at')
            ->assertSee('solicitar\/horarios', false); // URL dentro do @js (barras escapadas)
    }

    public function test_service_of_another_business_is_refused()
    {
        $other = \App\Models\Business::factory()->create(['slug' => 'outra']);
        $foreign = \App\Models\Service::forceCreate(['business_id' => $other->id, 'name' => 'Outro', 'price' => 0]);

        $this->asCustomer()->getJson(route('app.service_requests.availability', ['service_id' => $foreign->id]))->assertStatus(422);
    }
}
