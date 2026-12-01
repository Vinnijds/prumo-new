<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security Headers Middleware
 *
 * Aplica headers HTTP de segurança em todas as respostas web.
 * DECISÃO ARQUITETURAL: implementado via middleware para ser centralizado
 * e facilmente auditável/modificável, em vez de configuração servidor.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Protege contra clickjacking
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Habilita proteção XSS do browser (compatibilidade legado)
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Evita MIME-sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Controle de informações no Referrer
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Força HTTPS em produção
        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
