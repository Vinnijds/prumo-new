<?php

namespace Tests\Feature\Solar;

use App\Models\Business;
use App\Models\Service;
use App\Models\User;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestInterest;
use App\Support\Company;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cenário comum: a empresa de energia solar com admin, dois instaladores, um cliente e um serviço.
 */
abstract class FieldServiceTestCase extends TestCase
{
    use RefreshDatabase;

    protected Business $solar;
    protected User $admin;
    protected User $installer;
    protected User $otherInstaller;
    protected User $customer;
    protected Service $service;

    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-11-02 08:00:00');
        \Carbon\Carbon::setTestNow('2026-11-02 08:00:00');

        $this->solar = Business::factory()->create(['name' => 'Sol Instalações', 'slug' => 'sol']);
        $this->useCompany($this->solar);
        $this->admin = $this->staff('admin', $this->solar);
        $this->installer = $this->staff('professional', $this->solar, 'Carlos Instalador');
        $this->otherInstaller = $this->staff('professional', $this->solar, 'Marina Instaladora');
        $this->customer = User::factory()->create(['role' => 'customer', 'business_id' => $this->solar->id, 'phone' => '11999990000']);
        $this->service = value(fn () => Service::create(['name' => 'Instalação de painéis', 'price' => 0]));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }

    protected function staff(string $role, Business $business, ?string $name = null): User
    {
        return User::factory()->create(array_filter(['role' => $role, 'status' => 'active', 'business_id' => $business->id, 'name' => $name]));
    }

    /** Cliente logado com a empresa escolhida no app. */
    protected function asCustomer(?User $customer = null, ?Business $business = null): static
    {
        return $this->actingAs($customer ?? $this->customer);
    }

    protected function address(array $overrides = []): array
    {
        return $overrides + [
            'postal_code' => '01310-100', 'street' => 'Avenida Paulista', 'number' => '1000', 'complement' => 'Conj. 12',
            'district' => 'Bela Vista', 'city' => 'São Paulo', 'state' => 'SP', 'reference' => 'Prédio espelhado',
        ];
    }

    /** Envia uma solicitação pelo app e devolve [solicitação] (o cliente acompanha pela aba Solicitações). */
    protected function submitRequest(array $address = []): array
    {
        $response = $this->asCustomer()->post(route('app.service_requests.store'), [
            'service_id' => $this->service->id,
            'description' => 'Telhado de cerâmica',
            'contact_name' => 'Cliente Solar',
            'contact_phone' => '(11) 99999-0000',
        ] + $this->address($address));

        $response->assertSessionHasNoErrors()->assertRedirectContains('/app/solicitacoes/');
        $request = ServiceRequest::withoutGlobalScopes()->latest('id')->firstOrFail();
        $response->assertRedirect(route('app.service_requests.show', $request));

        return [$request];
    }

    protected function accept(ServiceRequest $request): void
    {
        $this->actingAs($this->admin)->post(route('admin.service_requests.accept', $request))->assertSessionHasNoErrors();
    }

    /**
     * Fluxo de agendamento: o instalador pede, o admin libera e o instalador marca o dia (só dias; $time é
     * ignorado). A duração vem do serviço: $minutes vira dias (480 = 1 dia; menos = menos de 1 dia).
     */
    protected function schedule(ServiceRequest $request, ?User $installer = null, string $date = '2026-11-03', string $time = '09:00', int $minutes = 240, string $kind = 'service')
    {
        $installer ??= $this->installer;
        // Só dias: 8h ou mais vira dias inteiros (8h = 1 dia); menos que isso, "menos de 1 dia"
        value(fn () => $request->service()->first()->forceFill(['duration_days' => intdiv($minutes, 480) ?: null])->save());

        $interest = value(fn () => ServiceRequestInterest::firstOrCreate(
            ['service_request_id' => $request->id, 'professional_id' => $installer->id],
            ['status' => ServiceRequestInterest::PENDING],
        ));
        if ($interest->status === ServiceRequestInterest::PENDING) {
            $this->actingAs($this->admin)->post(route('admin.service_requests.release', [$request, $interest]));
        }

        return $this->actingAs($installer)->post(route('app.installer_schedule.store', $request), ['date' => $date, 'kind' => $kind]);
    }
}
