<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Support\Company;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Online, as visitas chegam pelo Cloudflare Worker da empresa, que repassa:
 *   X-Proxy-Secret     senha combinada (PROXY_SECRET); sem ela a requisição é recusada,
 *                      então o endereço direto do servidor não serve para nada
 *   X-Business-Slug    a empresa daquele endereço (precisa ser a empresa do sistema)
 *   X-Business-Host    o endereço que o visitante usou (ex: empresa.workers.dev)
 *
 * Os links e redirecionamentos passam a usar o endereço do visitante. Sem PROXY_SECRET
 * configurado (local), não faz nada.
 */
class TrustWorkerProxy
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('app.proxy_secret');

        if ($secret === '') {
            return $next($request);
        }

        // Verificação de saúde do servidor de hospedagem (não passa pelo Worker)
        if ($request->is('up')) {
            return $next($request);
        }

        if (!hash_equals($secret, (string) $request->header('X-Proxy-Secret'))) {
            abort(403, 'Acesso permitido somente pelo endereço da empresa.');
        }

        // Nomes antigos (X-Barbershop-*) ainda aceitos: Workers publicados antes da troca dos nomes os enviam
        $slug = (string) ($request->header('X-Business-Slug') ?? $request->header('X-Barbershop-Slug'));
        $host = strtolower((string) ($request->header('X-Business-Host') ?? $request->header('X-Barbershop-Host')));

        if (!preg_match('/^' . Business::SLUG_PATTERN . '$/', $slug) || !preg_match('/^[a-z0-9.-]+$/', $host)) {
            abort(400, 'Endereço da empresa inválido.');
        }

        // Workers de empresas da época da plataforma não abrem este sistema
        abort_unless($slug === Company::business()?->slug, 404, 'Empresa não encontrada.');

        // A requisição passa a ter o endereço do visitante, não o interno do servidor: tudo que monta
        // link a partir dela (paginação, fullUrlWithQuery, url.intended) aponta para o Worker
        $request->headers->set('host', $host);
        $request->server->set('HTTP_HOST', $host);
        $request->server->set('SERVER_NAME', $host);
        $request->server->set('SERVER_PORT', 443);
        $request->server->set('HTTPS', 'on');

        $root = 'https://' . $host;
        URL::forceRootUrl($root);
        URL::forceScheme('https');
        config(['app.url' => $root, 'app.admin_url' => $root, 'app.client_url' => $root]);

        $request->headers->remove('X-Proxy-Secret');

        return $next($request);
    }
}
