<?php

namespace Tests\Feature\Branding;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Personalização: nome público e logotipo da empresa, usados no site, nos logins, no app e no painel.
 */
class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['role' => 'admin', 'business_id' => $this->business->id]);
    }

    private function png(string $name = 'logo.png'): UploadedFile
    {
        // PNG 1x1 válido (não depende da extensão GD)
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    public function test_page_loads_for_admin_and_only_for_admin()
    {
        $this->actingAs($this->admin)->get(route('admin.branding.edit'))
            ->assertOk()->assertSee('Personalização')->assertSee('Nome público')
            ->assertDontSee('URL personalizada')->assertDontSee('Tipo de negócio');

        $installer = User::factory()->create(['role' => 'professional', 'business_id' => $this->business->id]);
        $this->app['auth']->forgetGuards();
        $this->actingAs($installer)->get(route('admin.branding.edit'))->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_saves_name_and_logo_and_values_are_shown_again()
    {
        $this->actingAs($this->admin)->put(route('admin.branding.update'), ['name' => 'Sol do Sertão', 'logo' => $this->png()])
            ->assertRedirect(route('admin.branding.edit'))->assertSessionHasNoErrors();

        $business = $this->business->fresh();
        $this->assertSame('Sol do Sertão', $business->name);
        $this->assertSame('empresa-teste', $business->slug); // o identificador não muda pela tela
        Storage::disk('public')->assertExists($business->logo_path);

        $this->actingAs($this->admin)->get(route('admin.branding.edit'))->assertSee('Sol do Sertão')->assertSee('Substituir logotipo');
    }

    public function test_replacing_logo_deletes_previous_file_and_saving_without_logo_keeps_it()
    {
        $this->actingAs($this->admin)->put(route('admin.branding.update'), ['name' => 'Sol', 'logo' => $this->png('a.png')]);
        $old = $this->business->fresh()->logo_path;

        $this->actingAs($this->admin)->put(route('admin.branding.update'), ['name' => 'Sol', 'logo' => $this->png('b.png')]);
        $new = $this->business->fresh()->logo_path;
        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);

        $this->actingAs($this->admin)->put(route('admin.branding.update'), ['name' => 'Sol Novo'])->assertSessionHasNoErrors();
        $this->assertSame($new, $this->business->fresh()->logo_path);
        Storage::disk('public')->assertExists($new);
    }

    public function test_invalid_logo_format_and_size_are_rejected()
    {
        $this->actingAs($this->admin)->put(route('admin.branding.update'), [
            'name' => 'Sol', 'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('logo');

        $big = $this->png();
        $this->actingAs($this->admin)->put(route('admin.branding.update'), [
            'name' => 'Sol', 'logo' => UploadedFile::fake()->createWithContent('big.png', file_get_contents($big->getPathname()) . str_repeat("\0", 2100 * 1024)),
        ])->assertSessionHasErrors('logo');

        $this->assertSame('Empresa Teste', $this->business->fresh()->name);
    }

    public function test_identity_appears_on_site_logins_app_and_panel()
    {
        Storage::disk('public')->put('businesses/logos/sol.png', 'x');
        $this->business->update(['name' => 'Sol Nobre', 'logo_path' => 'businesses/logos/sol.png']);

        foreach (['/', '/login', '/app/login', '/app/login/profissional'] as $url) {
            $this->get($url)->assertOk()->assertSee('<title>Sol Nobre</title>', false)->assertSee('Logotipo de Sol Nobre');
        }

        $this->actingAs($this->admin)->get(route('admin.services.index'))->assertOk()
            ->assertSee('<title>Sol Nobre</title>', false)->assertSee('Logotipo de Sol Nobre')->assertDontSee('Prumo');

        $installer = User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $this->business->id]);
        $this->app['auth']->forgetGuards();
        $this->actingAs($installer)->get(route('app.visits.index'))->assertOk()->assertSee('<title>Sol Nobre</title>', false);

        $customer = User::factory()->create(['role' => 'customer', 'business_id' => $this->business->id]);
        $this->app['auth']->forgetGuards();
        $this->actingAs($customer)->get(route('app.home'))->assertOk()->assertSee('<title>Sol Nobre</title>', false);
    }

    public function test_missing_logo_file_falls_back_to_the_default_icon()
    {
        $this->business->update(['logo_path' => 'businesses/logos/apagado.png']);

        $this->get(route('app.login'))->assertOk()->assertSee('Empresa Teste')->assertDontSee('Logotipo de Empresa Teste');
        $this->get('/')->assertOk()->assertDontSee('Logotipo de Empresa Teste');
    }

    public function test_unknown_paths_return_404_and_root_shows_the_site()
    {
        $this->get('/nao-existe')->assertNotFound();
        $this->get('/empresa-teste')->assertNotFound(); // não há mais página por empresa
        $this->get('/app/empresas')->assertNotFound();  // nem escolha de empresa
        $this->get('/')->assertOk()->assertSee('Empresa Teste')->assertSee(route('app.login'));
    }
}
