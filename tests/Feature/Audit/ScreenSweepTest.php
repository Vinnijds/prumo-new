<?php

namespace Tests\Feature\Audit;

use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Varredura de todas as telas acessíveis, com os dados da vitrine (solicitações e visitas em todas as situações):
 * cada perfil abre as próprias telas sem erro e nenhuma exibe texto residual de template, depuração,
 * idioma errado ou da antiga barbearia/plataforma.
 */
class ScreenSweepTest extends TestCase
{
    use RefreshDatabase;

    /** Os seeders criam a empresa de exemplo: sem a empresa padrão. */
    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    /** Textos que não devem aparecer para o usuário final. */
    private const FORBIDDEN = [
        'Log in', 'Log Out', 'Forgot your password', 'Remember me', 'Profile Information', 'Update Password',
        'Delete Account', 'Whoops', 'Lorem', 'TODO', 'FIXME', 'dd(', 'var_dump', 'New york', 'California',
        'Ex: Jone', 'jone@gmail.com', 'Simulando o design', 'Visual Placeholder', 'Undefined', 'Exception',
        'Save', 'Cancel', 'Saved.', 'Email Verification', 'Confirm Password', 'Reset Password', 'Password Reset Link',
        // Antiga barbearia / plataforma genérica
        'Barbearia', 'barbearia', 'Barbeiro', 'barbeiro', 'Comissão', 'Comissões', 'Caixa', 'Prumo',
        'Serviços externos', 'serviços externos', 'Tipo de negócio', 'Agendar horário',
    ];

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 10, 14, 10, 0));
        Storage::fake('attachments');
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(ShowcaseSeeder::class);

        $this->data = [
            'admin' => User::where('email', 'admin@solnobre.com')->firstOrFail(),
            'installer' => User::where('email', 'carlos@solnobre.com')->firstOrFail(),
            'customer' => User::where('phone', '11999990002')->firstOrFail(),
            'service' => Service::firstOrFail(),
            'requests' => ServiceRequest::pluck('id'),
            'visits' => Visit::where('professional_id', User::where('email', 'carlos@solnobre.com')->value('id'))->pluck('id'),
        ];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function screensFor(string $role): array
    {
        $d = $this->data;
        $mine = ServiceRequest::where('customer_id', $d['customer']->id)->pluck('id');

        return match ($role) {
            'guest' => ['/', '/login', '/forgot-password', '/reset-password/token-exemplo', '/app/login', '/app/login/profissional', '/app/cadastro/profissional'],
            'admin' => array_merge([
                '/dashboard', '/profile', '/admin/visao-geral', '/admin/solicitacoes', '/admin/visitas', '/admin/expediente',
                '/admin/clientes', '/admin/profissionais', '/admin/profissionais/create', "/admin/profissionais/{$d['installer']->id}/edit",
                '/admin/services', '/admin/services/create', "/admin/services/{$d['service']->id}/edit",
                '/admin/area-de-atendimento', '/admin/personalizacao', '/admin/configuracoes',
            ], $d['requests']->map(fn ($id) => "/admin/solicitacoes/$id")->all()),
            'customer' => array_merge(
                ['/app/home', '/app/solicitar', '/app/solicitacoes', '/app/perfil', '/app/perfil/editar'],
                $mine->map(fn ($id) => "/app/solicitacoes/$id")->all(),
            ),
            'installer' => array_merge(
                ['/app/visitas', '/app/profissional/servicos', '/app/profissional/perfil'],
                $d['visits']->map(fn ($id) => "/app/visitas/$id")->all(),
            ),
        };
    }

    public function test_every_screen_renders_without_errors_or_residual_text()
    {
        $this->assertNotEmpty($this->data['requests'], 'A vitrine deveria criar solicitações');
        $problems = [];

        foreach (['guest', 'admin', 'customer', 'installer'] as $role) {
            foreach ($this->screensFor($role) as $url) {
                $this->app['auth']->forgetGuards();
                $request = $role === 'guest' ? $this : $this->actingAs($this->data[$role]);
                $response = $request->get($url);

                if ($response->status() !== 200) {
                    $problems[] = "[$role] $url → HTTP {$response->status()}";
                    continue;
                }
                $html = $response->getContent();
                $text = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', '', $html))));
                foreach (self::FORBIDDEN as $needle) {
                    // Palavra inteira (evita confundir "Cancel" com "Cancelar")
                    if (preg_match('/(?<![\p{L}])' . preg_quote($needle, '/') . '(?![\p{L}])/u', $text)) {
                        $problems[] = "[$role] $url → texto \"$needle\"";
                    }
                }
            }
        }

        $this->assertSame([], $problems, "Problemas encontrados:\n" . implode("\n", $problems));
    }

    public function test_admin_success_messages_are_shown_on_every_screen()
    {
        $this->actingAs($this->data['admin']);

        foreach (['/admin/solicitacoes', '/admin/services', '/admin/profissionais', '/dashboard'] as $url) {
            $this->withSession(['success' => 'Mensagem de teste'])->get($url)
                ->assertOk()->assertSee('Mensagem de teste');
        }
    }

    public function test_routes_without_screens_do_not_crash()
    {
        $d = $this->data;
        $this->actingAs($d['admin']);

        foreach ([
            "/admin/services/{$d['service']->id}",
            "/admin/profissionais/{$d['installer']->id}",
            '/admin/clientes/create',
            "/admin/clientes/{$d['customer']->id}",
            "/admin/clientes/{$d['customer']->id}/edit",
        ] as $url) {
            $this->assertLessThan(500, $this->get($url)->status(), "$url quebrou");
        }
    }
}
