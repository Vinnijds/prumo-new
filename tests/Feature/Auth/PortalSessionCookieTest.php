<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin (ADMIN_PORT) e app usam cookies de sessão diferentes: estar logado como admin
 * numa aba e como instalador em outra não pode derrubar a sessão da outra aba.
 */
class PortalSessionCookieTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_portal_uses_its_own_session_cookie()
    {
        $base = preg_replace('/_(admin|app)$/', '', config('session.cookie'));
        $adminPort = config('app.admin_port');

        $this->get("http://localhost:{$adminPort}/login")
            ->assertCookie("{$base}_admin")
            ->assertCookieMissing("{$base}_app");

        $this->get('http://localhost:' . config('app.app_port') . '/app/login')
            ->assertCookie("{$base}_app")
            ->assertCookieMissing("{$base}_admin");
    }

    public function test_admin_remember_me_does_not_leak_into_the_app()
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin', 'password' => bcrypt('password')]);
        $adminPort = config('app.admin_port');
        $appPort = config('app.app_port');
        $shared = \Illuminate\Support\Facades\Auth::guard('web')->getRecallerName();

        $login = $this->post("http://localhost:{$adminPort}/login", [
            'email' => $admin->email, 'password' => 'password', 'remember' => 'on',
        ]);
        $login->assertCookie("{$shared}_admin")->assertCookieMissing($shared);
        $remember = $login->getCookie("{$shared}_admin", false)->getValue();

        // Nova visita sem sessão (como outra aba / sessão expirada)
        $this->app['session']->driver()->flush();
        $this->app['auth']->forgetGuards();

        // App: o "lembrar" do admin não autentica ninguém, o login do app abre normalmente
        $this->withUnencryptedCookie("{$shared}_admin", $remember)
            ->get("http://localhost:{$appPort}/app/login")
            ->assertOk()
            ->assertSee('Sou Cliente');
        $this->assertGuest();

        // Admin: o próprio "lembrar" continua funcionando no painel
        $this->app['session']->driver()->flush();
        $this->app['auth']->forgetGuards();
        $this->withUnencryptedCookie("{$shared}_admin", $remember)
            ->get("http://localhost:{$adminPort}/dashboard")
            ->assertOk();
        $this->assertAuthenticatedAs($admin);
    }
}
