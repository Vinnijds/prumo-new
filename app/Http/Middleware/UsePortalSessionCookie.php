<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cookie de sessão separado por área: admin, profissional e cliente (ver Portal::sessionArea).
 *
 * O navegador compartilha cookies entre portas do mesmo host. Com um cookie único,
 * entrar como instalador no app trocava a sessão usada pela aba do admin (e vice-versa):
 * o middleware do outro portal deslogava a sessão e a ação seguinte voltava ao login,
 * exigindo repetir cada ação. Precisa rodar antes do StartSession.
 */
class UsePortalSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $base = preg_replace('/_(admin|app|pro)$/', '', (string) config('session.cookie'));
        $portal = \App\Support\Portal::sessionArea($request);
        $name = "{$base}_{$portal}";

        config(['session.cookie' => $name]);
        // Caso a sessão já tenha sido criada nesta execução, alinha o nome também
        app('session')->driver()->setName($name);

        return $next($request);
    }
}
