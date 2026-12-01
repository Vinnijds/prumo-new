<?php

namespace Tests\Feature\Online;

use App\Models\Business;
use App\Models\User;
use App\Support\Portal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Modo online: a empresa tem um endereço (Cloudflare Worker) e as visitas chegam com a senha do proxy,
 * o identificador da empresa e o endereço usado pelo visitante. O banco ainda guarda outras empresas
 * (época da plataforma): os Workers delas não abrem o sistema e as contas delas são desconectadas.
 */
class OnlineModeTest extends TestCase
{
    use RefreshDatabase;

    /** Cenário próprio com a empresa do sistema e uma antiga no banco: sem a empresa padrão dos testes. */
    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    private const SECRET = 'segredo-de-teste';
    private const HOST = 'solnobre.workers.dev';

    private Business $company;
    private Business $legacy;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.portal_mode' => 'path',
            'app.proxy_secret' => self::SECRET,
            'filesystems.disks.public.driver' => 'database',
        ]);
        Storage::forgetDisk('public');

        $this->company = $this->company('Sol Nobre', 'solnobre');
        $this->legacy = $this->company('Cortexa', 'cortexa');
        $this->useCompany($this->company);
    }

    private function company(string $name, string $slug): Business
    {
        $admin = User::factory()->create(['role' => 'admin', 'business_id' => null]);
        $company = Business::create(['owner_id' => $admin->id, 'name' => $name, 'slug' => $slug]);
        $admin->forceFill(['business_id' => $company->id])->save();

        return $company;
    }

    private function viaWorker(string $slug = 'solnobre', string $host = self::HOST): static
    {
        return $this->withHeaders(['X-Proxy-Secret' => self::SECRET, 'X-Business-Slug' => $slug, 'X-Business-Host' => $host]);
    }

    public function test_workers_already_published_with_the_old_header_names_still_work()
    {
        $this->withHeaders(['X-Proxy-Secret' => self::SECRET, 'X-Barbershop-Slug' => 'solnobre', 'X-Barbershop-Host' => self::HOST])
            ->get('/app/login')->assertOk()->assertSee('Sol Nobre');
    }

    public function test_direct_access_without_the_worker_is_refused()
    {
        $this->get('/')->assertForbidden();
        $this->withHeaders(['X-Proxy-Secret' => 'errado', 'X-Business-Slug' => 'solnobre', 'X-Business-Host' => self::HOST])
            ->get('/')->assertForbidden();

        // Verificação de saúde da hospedagem continua respondendo
        $this->get('/up')->assertOk();
    }

    public function test_root_shows_the_company_site_and_workers_of_other_companies_do_not_open_it()
    {
        $this->viaWorker()->get('/')->assertOk()->assertSee('Sol Nobre')->assertSee('https://' . self::HOST . '/app/login');
        $this->viaWorker()->get('/app/login')->assertOk()->assertSee('Sol Nobre')->assertDontSee('Cortexa');

        $this->viaWorker('cortexa', 'cortexa.noprumo.workers.dev')->get('/')->assertNotFound();
        $this->viaWorker('nao-existe', 'nao-existe.workers.dev')->get('/')->assertNotFound();
    }

    public function test_portals_are_split_by_path()
    {
        $portal = fn (string $path) => Portal::current(Request::create('https://' . self::HOST . $path));

        foreach (['/login', '/admin', '/admin/solicitacoes', '/dashboard', '/profile', '/forgot-password', '/reset-password/abc'] as $path) {
            $this->assertSame('admin', $portal($path), $path);
        }
        foreach (['/', '/app/login', '/app/home', '/app/visitas'] as $path) {
            $this->assertSame('app', $portal($path), $path);
        }
    }

    public function test_admin_uses_the_company_address()
    {
        $admin = User::find($this->company->owner_id);

        $this->actingAs($admin)->viaWorker()->get('/admin')->assertRedirect('https://' . self::HOST . '/dashboard');
        $this->actingAs($admin)->viaWorker()->get('/dashboard')->assertOk()->assertSee('<title>Sol Nobre</title>', false);
    }

    public function test_accounts_of_the_legacy_company_are_logged_out()
    {
        $legacyAdmin = User::find($this->legacy->owner_id);
        $this->actingAs($legacyAdmin)->viaWorker()->get('/dashboard')
            ->assertRedirect('https://' . self::HOST . '/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $installer = User::factory()->create(['role' => 'professional', 'status' => 'active', 'business_id' => $this->legacy->id]);
        $this->actingAs($installer)->viaWorker()->get('/app/visitas')
            ->assertRedirect('https://' . self::HOST . '/app/login/profissional');
        $this->assertGuest();

        $customer = User::factory()->create(['role' => 'customer', 'business_id' => $this->legacy->id]);
        $this->actingAs($customer)->viaWorker()->get('/app/home')->assertRedirect('https://' . self::HOST . '/app/login');
        $this->assertGuest();
    }

    public function test_links_built_from_the_request_use_the_company_address()
    {
        $admin = User::find($this->company->owner_id);
        User::factory()->count(12)->create(['role' => 'customer', 'business_id' => $this->company->id]);

        // Paginação de Clientes (fullUrlWithQuery) nunca aponta para o servidor interno
        $customers = $this->actingAs($admin)->viaWorker()->get('/admin/clientes')->assertOk()->getContent();
        $this->assertStringContainsString('https://' . self::HOST . '/admin/clientes?page=2', $customers);
        $this->assertStringNotContainsString('localhost', $customers);
    }

    public function test_customer_uses_the_app_through_the_company_address()
    {
        $customer = User::factory()->create(['role' => 'customer', 'business_id' => $this->company->id]);

        $this->actingAs($customer)->viaWorker()->get('/app/home')->assertOk()->assertSee('<title>Sol Nobre</title>', false);
    }

    public function test_uploaded_files_are_kept_in_the_database_and_served()
    {
        Storage::disk('public')->put('businesses/logos/sol.png', 'conteudo-da-imagem');
        $this->company->update(['logo_path' => 'businesses/logos/sol.png']);

        $this->assertDatabaseHas('stored_files', ['path' => 'businesses/logos/sol.png']);
        $this->assertSame('https://' . self::HOST . '/arquivos/businesses/logos/sol.png', $this->viaWorker()->get('/app/login')->getOriginalContent()->getData()['business']->logo_url);

        $this->viaWorker()->get('/arquivos/businesses/logos/sol.png')->assertOk()->assertContent('conteudo-da-imagem');
        $this->viaWorker()->get('/arquivos/nao-existe.png')->assertNotFound();
    }
}
