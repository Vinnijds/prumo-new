<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\ProfessionalApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Códigos de indicação: só o código atual de admin/profissional ativo da mesma empresa vale; não aprova nada.
 */
class ReferralCodeTest extends TestCase
{
    use RefreshDatabase;

    private Business $shop;
    private User $admin;
    private User $installer;

    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->shop = Business::factory()->create(['name' => 'Sol', 'slug' => 'sol']);
        $this->useCompany($this->shop);
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'business_id' => $this->shop->id]);
        $this->installer = User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $this->shop->id, 'name' => 'Carlos Instalador']);
    }

    private function codeOf(User $user): ?string
    {
        $this->actingAs($user)->post(route($user->isAdmin() ? 'admin.referral.generate' : 'app.professional.referral.generate'))->assertSessionHasNoErrors();

        return $user->fresh()->referral_code;
    }

    private function apply(?string $code, string $email = 'joana@exemplo.com', ?Business $business = null)
    {
        auth()->logout();

        return $this->post(route('app.professional.apply.store'), [
            'name' => 'Joana', 'email' => $email, 'phone' => '(81) 99999-1234',
            'password' => 'senha-forte-123', 'password_confirmation' => 'senha-forte-123', 'referral_code' => $code,
        ]);
    }

    public function test_referred_application_is_flagged_but_not_approved()
    {
        $code = $this->codeOf($this->installer);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $code);

        $this->apply(strtolower($code))->assertSessionHasNoErrors();
        $application = ProfessionalApplication::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($this->installer->id, $application->referred_by);
        $this->assertSame(ProfessionalApplication::PENDING, $application->status);
        $this->assertFalse(User::where('email', 'joana@exemplo.com')->exists());

        // Indicado aparece primeiro e com "Indicado por"
        $this->apply(null, 'ana@exemplo.com')->assertSessionHasNoErrors();
        ProfessionalApplication::withoutGlobalScopes()->where('email', 'ana@exemplo.com')->update(['created_at' => now()->subDay()]);
        $html = $this->actingAs($this->admin)->get(route('admin.professionals.index'))->assertSee('Indicado por: Carlos Instalador')->getContent();
        $this->assertLessThan(strpos($html, 'ana@exemplo.com'), strpos($html, 'joana@exemplo.com'));
    }

    public function test_new_code_revokes_the_old_one_and_revoked_codes_fail()
    {
        $old = $this->codeOf($this->installer);
        $new = $this->codeOf($this->installer);
        $this->assertNotSame($old, $new);

        $this->apply($old)->assertSessionHasErrors('referral_code');

        $this->actingAs($this->installer)->delete(route('app.professional.referral.revoke'));
        $this->assertNull($this->installer->fresh()->referral_code);
        $this->apply($new)->assertSessionHasErrors('referral_code');
        $this->assertSame(0, ProfessionalApplication::withoutGlobalScopes()->count());
    }

    public function test_codes_of_inactive_users_or_other_businesses_fail()
    {
        $adminCode = $this->codeOf($this->admin);
        $installerCode = $this->codeOf($this->installer);

        $this->installer->update(['status' => 'inactive']);
        $this->apply($installerCode)->assertSessionHasErrors('referral_code');

        // Código de alguém de outra empresa do banco não vale aqui
        $other = Business::factory()->create(['slug' => 'outra']);
        User::factory()->create(['role' => 'admin', 'status' => 'active', 'business_id' => $other->id, 'referral_code' => 'OUTRA234']);
        $this->apply('OUTRA234', 'x@exemplo.com')->assertSessionHasErrors('referral_code');
        $this->apply('NAOEXISTE')->assertSessionHasErrors('referral_code');

        $this->apply($adminCode)->assertSessionHasNoErrors();
        $this->assertSame($this->admin->id, ProfessionalApplication::withoutGlobalScopes()->sole()->referred_by);

        // Inativo não gera código novo
        $this->actingAs($this->installer->fresh())->post(route('app.professional.referral.generate'));
        $this->assertSame($installerCode, $this->installer->fresh()->referral_code);
    }
}
