<?php

namespace Tests\Feature\Platform;

use App\Models\Business;
use App\Models\User;
use App\Support\Portal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Áreas de sessão (admin, instalador e cliente têm cookies próprios: dá para ficar logado nas três
 * no mesmo navegador) e a saída, que volta para o site da empresa.
 */
class SessionAreasTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_area_has_its_own_session_cookie()
    {
        $area = fn (string $path) => Portal::sessionArea(Request::create('http://localhost' . $path));

        $this->assertSame('admin', $area('/admin/services'));
        $this->assertSame('admin', $area('/logout'));
        foreach (['/app/login/profissional', '/app/profissional', '/app/profissional/sair', '/app/visitas', '/app/visitas/3'] as $path) {
            $this->assertSame('pro', $area($path), $path);
        }
        foreach (['/', '/app/login', '/app/home', '/app/perfil', '/app/sair', '/app/solicitacoes'] as $path) {
            $this->assertSame('app', $area($path), $path);
        }

        $base = preg_replace('/_(admin|app|pro)$/', '', (string) config('session.cookie'));
        $this->get('/app/login')->assertCookie("{$base}_app");
        $this->get('/app/login/profissional')->assertCookie("{$base}_pro");
        $this->get('/login')->assertCookie("{$base}_admin");
    }

    public function test_customer_and_installer_log_out_back_to_the_site()
    {
        $customer = User::factory()->create(['role' => 'customer', 'business_id' => $this->business->id]);
        $installer = User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $this->business->id]);

        $this->actingAs($customer)->post(route('app.logout'))->assertRedirect('/');
        $this->assertGuest();

        $this->actingAs($installer)->post(route('app.professional.logout'))->assertRedirect('/');
        $this->assertGuest();

        $this->get(route('app.professional.login.page'))->assertOk()->assertSee($this->business->name)->assertSee('E-mail');
    }

    public function test_installer_logs_in_on_its_own_page_and_accounts_of_other_companies_do_not()
    {
        $other = Business::factory()->create(['slug' => 'antiga']);
        User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $this->business->id, 'email' => 'diego@teste.local']);
        User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $other->id, 'email' => 'carlos@teste.local']);

        $this->post(route('app.professional.login'), ['email' => 'diego@teste.local', 'password' => 'password'])
            ->assertRedirect(route('app.professional.home'));
        auth()->logout();

        // Instalador de outra empresa do banco não entra
        $this->from(route('app.professional.login.page'))->post(route('app.professional.login'), ['email' => 'carlos@teste.local', 'password' => 'password'])
            ->assertRedirect(route('app.professional.login.page'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
