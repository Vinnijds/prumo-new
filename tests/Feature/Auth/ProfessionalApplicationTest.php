<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\ProfessionalApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cadastro pedido pelo próprio profissional: fica pendente, sem acesso, até um admin da mesma empresa aprovar.
 */
class ProfessionalApplicationTest extends TestCase
{
    use RefreshDatabase;

    private Business $shop;
    private User $admin;

    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->shop = Business::factory()->create(['name' => 'Sol', 'slug' => 'sol']);
        $this->useCompany($this->shop);
        $this->admin = User::factory()->create(['role' => 'admin', 'business_id' => $this->shop->id]);
    }

    private function guestAt(Business $business): static
    {
        return $this;
    }

    private function apply(array $overrides = [], ?Business $business = null)
    {
        return $this->guestAt($business ?? $this->shop)->post(route('app.professional.apply.store'), $overrides + [
            'name' => 'Joana Instaladora', 'email' => 'Joana@Exemplo.com', 'phone' => '(81) 99999-1234',
            'password' => 'senha-forte-123', 'password_confirmation' => 'senha-forte-123', 'message' => 'Equipe do Carlos',
        ]);
    }

    private function login(string $password = 'senha-forte-123')
    {
        return $this->guestAt($this->shop)->post(route('app.professional.login'), ['email' => 'joana@exemplo.com', 'password' => $password]);
    }

    private function application(): ProfessionalApplication
    {
        return ProfessionalApplication::withoutGlobalScopes()->firstOrFail();
    }

    public function test_application_stays_pending_without_any_access()
    {
        $this->guestAt($this->shop)->get(route('app.professional.apply'))->assertOk()->assertSee('Sol');
        $this->apply(['role' => 'admin', 'business_id' => 999])->assertRedirect(route('app.professional.login.page'))->assertSessionHasNoErrors();

        $application = $this->application();
        $this->assertSame(ProfessionalApplication::PENDING, $application->status);
        $this->assertSame($this->shop->id, $application->business_id); // a empresa vem do endereço, não do formulário
        $this->assertSame('joana@exemplo.com', $application->email);
        $this->assertFalse(User::where('email', 'joana@exemplo.com')->exists());

        $this->login()->assertSessionHasErrors(['email' => 'Seu cadastro ainda está em análise pela empresa. Você poderá entrar assim que for aprovado.']);
        $this->assertGuest();
        // Senha errada não revela que existe pedido
        $this->login('outra-senha')->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    }

    public function test_admin_approves_and_the_professional_can_log_in()
    {
        $this->apply();
        $this->actingAs($this->admin)->get(route('admin.professionals.index'))->assertSee('Pedidos de cadastro')->assertSee('Joana Instaladora');

        $this->actingAs($this->admin)->post(route('admin.professional_applications.approve', $this->application()))->assertSessionHasNoErrors();

        $user = User::where('email', 'joana@exemplo.com')->firstOrFail();
        $this->assertSame('professional', $user->role->value ?? $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame($this->shop->id, $user->business_id);
        $this->assertSame(ProfessionalApplication::APPROVED, $this->application()->status);
        $this->assertSame($user->id, $this->application()->user_id);

        // Aprovar de novo não cria outra conta
        $this->actingAs($this->admin)->post(route('admin.professional_applications.approve', $this->application()))->assertSessionHasErrors('application');
        $this->assertSame(1, User::where('email', 'joana@exemplo.com')->count());

        auth()->logout();
        $this->login()->assertRedirect(route('app.professional.home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_rejection_is_shown_to_the_candidate_who_can_apply_again()
    {
        $this->apply();
        $this->actingAs($this->admin)->post(route('admin.professional_applications.reject', $this->application()), ['reason' => 'Não faz parte da equipe'])->assertSessionHasNoErrors();
        auth()->logout();

        $this->login()->assertSessionHasErrors(['email' => 'Seu pedido de cadastro não foi aprovado pela empresa. Motivo: Não faz parte da equipe']);
        $this->assertFalse(User::where('email', 'joana@exemplo.com')->exists());

        $this->apply()->assertSessionHasNoErrors();
        $this->assertSame(ProfessionalApplication::PENDING, $this->application()->status);
        $this->assertSame(1, ProfessionalApplication::withoutGlobalScopes()->count());
    }

    public function test_duplicates_are_refused()
    {
        $this->apply();
        $this->apply()->assertSessionHasErrors(['email' => 'Já recebemos um pedido com este e-mail. Aguarde a análise da empresa.']);

        User::factory()->create(['role' => 'professional', 'email' => 'carlos@exemplo.com', 'business_id' => $this->shop->id]);
        $this->apply(['email' => 'carlos@exemplo.com'])->assertSessionHasErrors('email');
        $this->apply(['email' => 'ana@exemplo.com', 'password_confirmation' => 'diferente'])->assertSessionHasErrors('password');
        $this->assertSame(1, ProfessionalApplication::withoutGlobalScopes()->count());
    }

    public function test_only_admins_of_the_same_business_decide()
    {
        $this->apply();
        $application = $this->application();

        $other = Business::factory()->create(['slug' => 'outra']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'business_id' => $other->id]);
        // Admin de outra empresa do banco é desconectado e não decide
        $this->actingAs($otherAdmin)->post(route('admin.professional_applications.approve', $application))->assertRedirect('/login');
        $this->actingAs($otherAdmin)->post(route('admin.professional_applications.reject', $application))->assertRedirect('/login');

        $professional = User::factory()->create(['role' => 'professional', 'business_id' => $this->shop->id]);
        $this->actingAs($professional)->post(route('admin.professional_applications.approve', $application));

        $this->assertSame(ProfessionalApplication::PENDING, $application->fresh()->status);
        $this->assertFalse(User::where('email', 'joana@exemplo.com')->exists());
    }
}
