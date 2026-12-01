<?php

namespace Tests\Feature\Solar;

use App\Models\Setting;
use App\Models\ServiceRequest;
use App\Support\Company;

/**
 * Configurações do admin para a preferência do cliente: até quantos dias à frente ele vê e se pode indicar um período.
 * "Hoje": segunda 02/11/2026 às 08:00; expediente seg–sex 08–17.
 */
class CustomerPreferenceSettingsTest extends FieldServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Models\Setting::put('workdays', '1,2,3,4,5'); // seg a sex
    }

    private function saveSettings(int $days, bool $range)
    {
        return $this->actingAs($this->admin)->post(route('admin.settings.update'), [
            'customer_booking_days' => $days, 'customer_date_range' => $range ? '1' : '0',
        ]);
    }

    private function availableDates(): array
    {
        return array_column($this->asCustomer()->getJson(route('app.service_requests.availability', ['service_id' => $this->service->id]))->json('days'), 'date');
    }

    private function requestWith(array $preference)
    {
        return $this->asCustomer()->post(route('app.service_requests.store'), [
            'service_id' => $this->service->id, 'contact_name' => 'Cliente', 'contact_phone' => '(11) 99999-0000',
        ] + $preference + $this->address());
    }

    public function test_admin_sets_how_many_days_ahead_the_customer_sees()
    {
        $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertOk()
            ->assertSee('Até quantos dias à frente o cliente pode sugerir a visita')->assertSee('Permitir que o cliente indique um período');

        $this->saveSettings(3, true)->assertSessionHasNoErrors();
        // 3 dias = hoje (seg), ter e qua
        $this->assertSame(['2026-11-02', '2026-11-03', '2026-11-04'], $this->availableDates());

        $this->saveSettings(0, true)->assertSessionHasErrors('customer_booking_days');
        $this->saveSettings(181, true)->assertSessionHasErrors('customer_booking_days');
        $this->assertSame('3', value(fn () => Setting::getVal('customer_booking_days')));
    }

    public function test_customer_can_suggest_a_period_when_allowed()
    {
        $this->requestWith(['preferred_from' => '2026-11-03', 'preferred_until' => '2026-11-06'])->assertSessionHasNoErrors();

        $request = ServiceRequest::withoutGlobalScopes()->latest('id')->firstOrFail();
        $this->assertSame('2026-11-03', $request->preferred_from->toDateString());
        $this->assertSame('2026-11-06', $request->preferred_until->toDateString());
        $this->assertNull($request->preferred_starts_at);
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))->assertSee('qualquer dia entre 03/11 e 06/11/2026');
    }

    public function test_invalid_periods_are_refused()
    {
        $this->saveSettings(10, true);
        $count = ServiceRequest::withoutGlobalScopes()->count();

        $this->requestWith(['preferred_from' => '2026-11-06', 'preferred_until' => '2026-11-03'])->assertSessionHasErrors('preferred_until'); // invertido
        $this->requestWith(['preferred_from' => '2026-11-03', 'preferred_until' => '2026-12-20'])->assertSessionHasErrors('preferred_from'); // além do limite
        $this->requestWith(['preferred_from' => '2026-11-07', 'preferred_until' => '2026-11-08'])->assertSessionHasErrors('preferred_from'); // fim de semana, sem expediente

        $this->assertSame($count, ServiceRequest::withoutGlobalScopes()->count());
    }

    public function test_period_is_refused_when_the_business_does_not_allow_it()
    {
        $this->saveSettings(30, false);
        $this->asCustomer()->get(route('app.service_requests.create'))->assertOk()->assertDontSee('Um período');
        $this->requestWith(['preferred_from' => '2026-11-03', 'preferred_until' => '2026-11-04'])->assertSessionHasErrors('preferred_from');

        // Um dia só continua valendo
        $this->requestWith(['preferred_from' => '2026-11-03', 'preferred_until' => '2026-11-03'])->assertSessionHasNoErrors();
    }
}
