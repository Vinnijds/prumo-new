<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Qual portal atende a requisição: "admin" (painel do admin) ou "app" (site, cliente e instalador).
 * Dentro do app, o instalador tem área de sessão própria (sessionArea).
 *
 * Local: pela porta (ADMIN_PORT = admin, as demais = app).
 * Online (PORTAL_MODE=path): tudo chega pela porta 443, então vale o caminho.
 */
class Portal
{
    /** Caminhos do painel do admin no modo online (o resto é app ou página pública). */
    private const ADMIN_PATHS = [
        'admin', 'admin/*', 'login', 'logout', 'dashboard', 'profile', 'forgot-password',
        'reset-password', 'reset-password/*', 'confirm-password', 'password', 'verify-email', 'verify-email/*',
        'email/*',
    ];

    /**
     * Páginas do instalador dentro do app (login, visitas, serviços, perfil, sair).
     * Têm cookie de sessão próprio: cliente e instalador podem ficar logados no mesmo navegador.
     */
    private const PROFESSIONAL_PATHS = [
        'app/login/profissional', 'app/profissional', 'app/profissional/*',
        'app/visitas', 'app/visitas/*',
    ];

    public static function byPath(): bool
    {
        return config('app.portal_mode') === 'path';
    }

    public static function current(Request $request): string
    {
        // Online e nos testes automatizados (sem portas separadas) vale o caminho
        if (self::byPath() || app()->environment('testing')) {
            return $request->is(...self::ADMIN_PATHS) ? 'admin' : 'app';
        }

        return (int) $request->getPort() === config('app.admin_port') ? 'admin' : 'app';
    }

    /**
     * Área da sessão (cada uma com o próprio cookie de sessão e de "lembrar de mim"):
     * "admin" (painel), "pro" (instalador no app) ou "app" (cliente e visitante).
     */
    public static function sessionArea(Request $request): string
    {
        if (self::isAdmin($request)) {
            return 'admin';
        }

        return $request->is(...self::PROFESSIONAL_PATHS) ? 'pro' : 'app';
    }

    public static function isProfessionalArea(Request $request): bool
    {
        return self::sessionArea($request) === 'pro';
    }

    /** Login de quem não está autenticado nesta área. */
    public static function loginUrl(Request $request): string
    {
        return match (self::sessionArea($request)) {
            'admin' => '/login',
            'pro' => route('app.professional.login.page'),
            default => route('app.login'),
        };
    }

    public static function isAdmin(Request $request): bool
    {
        return self::current($request) === 'admin';
    }
}
