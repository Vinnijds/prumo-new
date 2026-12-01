<?php

namespace Tests\Feature\Audit;

use App\Models\Business;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Correções dos problemas de lógica apontados na auditoria (item C do relatório) que valem para o sistema solar:
 * cadastro de instaladores, login do cliente, contas sem empresa e confirmação de exclusões.
 */
class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    /** Cenário próprio (empresa criada no setUp e usuários sem empresa): sem a empresa padrão. */
    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    private User $admin;
    private Business $company;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 10, 14, 10, 0)); // quarta-feira

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->company = Business::create(['owner_id' => $this->admin->id, 'name' => 'Sol Auditoria', 'slug' => 'sol-auditoria']);
        $this->admin->forceFill(['business_id' => $this->company->id])->save();
        $this->useCompany($this->company);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function installer(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $this->company->id] + $attributes);
    }

    // C1 — cadastro de instalador grava todos os campos do formulário
    public function test_installer_creation_saves_every_form_field()
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.professionals.store'), [
            'name' => 'Diego Souza', 'email' => 'diego@teste.com', 'password' => 'senha-segura-123', 'password_confirmation' => 'senha-segura-123',
            'phone' => '(11) 98888-7777', 'job_title' => 'Instalador sênior', 'avatar' => UploadedFile::fake()->create('foto.jpg', 120, 'image/jpeg'),
            'street' => 'Rua A, 10', 'complement' => 'Sala 2', 'city' => 'São Paulo', 'state' => 'SP', 'postal_code' => '01000-000',
        ])->assertRedirect(route('admin.professionals.index'));

        $installer = User::where('email', 'diego@teste.com')->firstOrFail();
        $this->assertSame('professional', $installer->role);
        $this->assertSame('11988887777', $installer->phone);
        $this->assertSame('Instalador sênior', $installer->job_title);
        $this->assertSame('São Paulo', $installer->city);
        $this->assertSame('SP', $installer->state);
        $this->assertSame($this->company->id, $installer->business_id);
        Storage::disk('public')->assertExists($installer->avatar);
    }

    // C2 — edição do instalador: nome, telefone, cargo e desativar
    public function test_installer_can_be_edited_and_deactivated()
    {
        $installer = $this->installer();

        $this->actingAs($this->admin)->put(route('admin.professionals.update', $installer), [
            'name' => 'Nome Novo', 'email' => $installer->email, 'phone' => '(11) 97777-6666', 'job_title' => 'Encarregado', 'status' => 'inactive',
        ])->assertRedirect(route('admin.professionals.index'))->assertSessionHasNoErrors();

        $installer->refresh();
        $this->assertSame('Nome Novo', $installer->name);
        $this->assertSame('inactive', $installer->status);
        $this->assertSame('11977776666', $installer->phone);
        $this->assertSame('Encarregado', $installer->job_title);
        $this->actingAs($this->admin)->get(route('admin.professionals.edit', $installer))->assertOk()->assertDontSee('Comissão');
    }

    public function test_customer_login_requires_code_when_otp_is_enabled()
    {
        config(['services.otp.enabled' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '11999990000', 'business_id' => $this->company->id]);

        $this->post(route('app.send_code'), ['phone' => '(11) 99999-0000'])
            ->assertRedirect(route('app.verify.page', ['phone' => '11999990000']));
        $this->assertGuest();
        $code = session('dev_otp_code');

        $this->post(route('app.verify.code'), ['phone' => '11999990000', 'code' => '0000' === $code ? '1111' : '0000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('app.verify.code'), ['phone' => '11999990000', 'code' => $code])
            ->assertRedirect(route('app.home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_customer_login_with_pin_when_otp_is_disabled()
    {
        config(['services.otp.enabled' => false]);
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '11999990000', 'business_id' => $this->company->id, 'password' => '2580', 'pin_set_at' => now()]);

        $this->post(route('app.send_code'), ['phone' => '(11) 99999-0000'])->assertSessionHas('login_step', 'pin');
        $this->assertGuest();
        $this->post(route('app.send_code'), ['phone' => '(11) 99999-0000', 'pin' => '2580'])->assertRedirect(route('app.home'));
        $this->assertAuthenticatedAs($customer);
        $this->post(route('app.verify.code'), ['phone' => '11999990000', 'code' => '1234'])->assertNotFound();
    }

    // C9 — conta sem empresa não vê dados (é desconectada)
    public function test_accounts_without_company_are_logged_out()
    {
        $orphanAdmin = User::factory()->create(['role' => 'admin', 'business_id' => null]);
        $this->actingAs($orphanAdmin)->get(route('admin.service_requests.index'))->assertRedirect('/login');
        $this->assertGuest();

        $orphanInstaller = User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => null]);
        $this->actingAs($orphanInstaller)->get(route('app.visits.index'))->assertRedirect(route('app.professional.login.page'));
        $this->assertGuest();
    }

    // C14 — exclusões usam a confirmação do sistema, não o confirm() do navegador
    public function test_deletions_use_the_system_confirmation_dialog()
    {
        $this->installer();
        Service::create(['name' => 'Limpeza de painéis', 'price' => 50, 'active' => true]);

        foreach (['admin.professionals.index', 'admin.services.index'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk()
                ->assertSee('data-confirm=', false)
                ->assertDontSee('return confirm(', false);
        }
    }
}
