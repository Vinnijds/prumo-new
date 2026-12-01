<?php

namespace Tests\Feature\Solar;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\ServiceLocation;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Visit;

/**
 * O banco de produção ainda guarda dados de outras empresas da época da plataforma. O sistema atende só a
 * empresa configurada (COMPANY_SLUG): contas de outra empresa não entram e os dados dela ficam invisíveis.
 */
class OtherCompanyDataTest extends FieldServiceTestCase
{
    public function test_accounts_of_another_company_are_logged_out_and_change_nothing()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request);
        $visit = Visit::withoutGlobalScopes()->firstOrFail();
        $area = value(fn () => ServiceArea::create(['city' => 'Osasco', 'state' => 'SP']));

        $rival = Business::factory()->create(['slug' => 'rival']);
        $rivalAdmin = $this->staff('admin', $rival);
        $rivalInstaller = $this->staff('professional', $rival);
        $rivalCustomer = User::factory()->create(['role' => 'customer', 'business_id' => $rival->id]);

        $this->actingAs($rivalAdmin)->get(route('admin.service_requests.index'))->assertRedirect('/login');
        $this->actingAs($rivalAdmin)->post(route('admin.service_requests.cancel', $request), ['reason' => 'x'])->assertRedirect('/login');
        $this->actingAs($rivalAdmin)->post(route('admin.visits.cancel', $visit), ['reason' => 'x'])->assertRedirect('/login');
        $this->actingAs($rivalAdmin)->delete(route('admin.service_areas.destroy', $area))->assertRedirect('/login');
        $this->actingAs($rivalInstaller)->get(route('app.visits.show', $visit))->assertRedirect(route('app.professional.login.page'));
        $this->actingAs($rivalInstaller)->post(route('app.open_requests.interest', $request))->assertRedirect(route('app.professional.login.page'));
        $this->actingAs($rivalCustomer)->post(route('app.service_requests.cancel', $request))->assertRedirect(route('app.login'));

        $this->assertSame(\App\Enums\VisitStatus::Scheduled, $visit->fresh()->status);
        $this->assertTrue(ServiceArea::withoutGlobalScopes()->whereKey($area->id)->exists());
        $this->assertGuest();
    }

    public function test_staff_of_another_company_cannot_log_in()
    {
        $rival = Business::factory()->create(['slug' => 'rival']);
        $rivalAdmin = $this->staff('admin', $rival);

        $this->post('/login', ['email' => $rivalAdmin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_data_of_another_company_is_invisible()
    {
        $rival = Business::factory()->create(['slug' => 'rival']);
        $customer = User::factory()->create(['role' => 'customer', 'business_id' => $rival->id]);
        $service = Service::forceCreate(['business_id' => $rival->id, 'name' => 'Serviço da outra', 'price' => 0]);
        $location = ServiceLocation::forceCreate(['business_id' => $rival->id, 'postal_code' => '01310-100', 'street' => 'Rua da Outra',
            'number' => '1', 'district' => 'Centro', 'city' => 'São Paulo', 'state' => 'SP']);
        $foreign = ServiceRequest::forceCreate(['business_id' => $rival->id, 'customer_id' => $customer->id, 'service_id' => $service->id,
            'service_location_id' => $location->id, 'contact_name' => 'Outra', 'contact_phone' => '11988887777']);

        $this->actingAs($this->admin)->get(route('admin.service_requests.index'))->assertOk()->assertDontSee('Rua da Outra');
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $foreign))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.services.index'))->assertOk()->assertDontSee('Serviço da outra');
        $this->actingAs($this->admin)->get(route('admin.clientes.index'))->assertOk()->assertDontSee($customer->name);
        $this->get('/')->assertOk()->assertDontSee('Serviço da outra');
    }

    public function test_without_a_defined_company_nothing_is_visible()
    {
        Business::factory()->create(['slug' => 'rival']);
        config(['app.company_slug' => null]); // duas empresas e nenhuma escolhida
        \App\Support\Company::forget();

        $this->assertNull(\App\Support\Company::id());
        $this->assertSame(0, Service::count());
        $this->get('/')->assertStatus(503);
        $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect('/login');
    }

    public function test_only_solar_screens_exist()
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()
            ->assertSee('Solicitações')->assertSee('Configurações')->assertSee('Instaladores')
            ->assertDontSee('Comissões')->assertDontSee('Caixa')->assertDontSee('Barbe');
        $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertOk()
            ->assertSee('Área de atendimento')->assertSee('Expediente')->assertSee('Personalização')
            ->assertDontSee('Antecedência mínima para o cliente cancelar');
        foreach (['/admin/agenda', '/admin/caixa', '/admin/comissoes', '/admin/relatorios', '/app/barbeiro/home', '/app/agendar', '/app/empresas'] as $path) {
            $this->actingAs($this->admin)->get($path)->assertNotFound();
        }
        $this->actingAs($this->installer)->get(route('app.professional.home'))->assertRedirect(route('app.visits.index'));
    }
}
