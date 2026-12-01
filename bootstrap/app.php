<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Painel do administrador (/admin)
            \Illuminate\Support\Facades\Route::middleware(['web', 'port:admin', 'auth', 'admin'])
                ->prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));

            // App do cliente e do instalador (/app)
            \Illuminate\Support\Facades\Route::middleware(['web', 'port:app'])
                ->prefix('app')->name('app.')->group(base_path('routes/client.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\IsAdmin::class,
            'is_customer' => \App\Http\Middleware\IsCustomer::class,
            'is_professional' => \App\Http\Middleware\IsProfessional::class,
            'port' => \App\Http\Middleware\EnsureCorrectPort::class,
        ]);

        // Redirecionamento do middleware 'guest' baseado no portal (porta local, caminho online).
        // Quando um usuário JÁ autenticado tenta acessar rotas de 'guest'
        // (ex: /login), ele é redirecionado para a página correta.
        $middleware->redirectUsersTo(function ($request) {
            if (\App\Support\Portal::isAdmin($request)) {
                // Porta admin: só redireciona se for admin de verdade
                if (auth()->check() && auth()->user()->isAdmin()) {
                    return route('dashboard');
                }
                // Não é admin? Desloga para limpar a sessão cruzada
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return '/login';
            }

            // App: redireciona para a home do cliente ou do profissional
            if (auth()->check()) {
                return auth()->user()->isProfessional()
                    ? route('app.professional.home')
                    : route('app.home');
            }

            return '/app/login';
        });

        // Redirecionamento do middleware 'auth' — onde mandar guests (não logados)
        $middleware->redirectGuestsTo(function ($request) {
            return \App\Support\Portal::loginUrl($request);
        });

        // Sair funciona mesmo com a página aberta além da validade da sessão (senão: erro 419 e, com
        // "lembrar de mim", a pessoa continuava logada). O máximo que um site de fora consegue é deslogar.
        $middleware->validateCsrfTokens(except: ['logout', 'app/sair', 'app/profissional/sair']);

        // Headers de segurança globais em todas as respostas web
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            // "Lembrar de mim" separado por portal (precisa rodar depois do EncryptCookies)
            \App\Http\Middleware\UsePortalRememberCookie::class,
            // Empresa do sistema, renovada a cada requisição; desconecta contas de outra empresa
            \App\Http\Middleware\ResolveCompany::class,
        ]);

        // A empresa precisa estar carregada antes dos parâmetros de rota serem resolvidos
        // (ex: /admin/services/{service} nunca encontra o serviço de outra empresa do banco)
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\ResolveCompany::class,
        );

        // O "lembrar de mim" por portal precisa rodar antes do middleware de autenticação
        // (o Laravel reordena o 'auth' por prioridade para antes dos middlewares anexados)
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\UsePortalRememberCookie::class,
        );

        // Sessão separada por portal (admin x app): precisa rodar antes do StartSession
        $middleware->web(prepend: [
            \App\Http\Middleware\UsePortalSessionCookie::class,
        ]);

        // Online: visitas repassadas pelo Cloudflare Worker da empresa (antes de tudo, inclusive /up)
        $middleware->prepend(\App\Http\Middleware\TrustWorkerProxy::class);

        // O Worker e a hospedagem ficam na frente do sistema: confia só no IP e no protocolo repassados
        // (porta e host não: a porta separa os portais localmente e o host vem do TrustWorkerProxy)
        $middleware->trustProxies(at: '*', headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Formulário enviado com a sessão já expirada (página aberta por muito tempo): em vez da tela
        // "419 Page Expired", volta para a página com aviso; recarregada, ela já tem uma chave válida.
        // (o Laravel converte TokenMismatchException em HttpException 419 antes deste ponto)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sua sessão expirou. Recarregue a página e tente de novo.'], 419);
            }

            return redirect()->back(fallback: \App\Support\Portal::loginUrl($request))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', 'Sua sessão expirou por inatividade. Confira os dados e envie de novo.');
        });
    })->create();

