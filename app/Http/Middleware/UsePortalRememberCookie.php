<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cookie "Lembrar de mim" separado por área (admin, profissional e cliente), como a sessão.
 *
 * O navegador compartilha cookies entre portas do mesmo host. Com um cookie único,
 * o "Lembrar de mim" do admin autenticava o admin dentro do app quando a sessão do app
 * estava vazia; o app então deslogava (perfil não permitido) e o login precisava ser
 * feito duas vezes. Roda depois do EncryptCookies (valores já descriptografados) e
 * renomeia o cookie enfileirado pelo guard antes de ele ser criptografado na resposta.
 */
class UsePortalRememberCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $shared = Auth::guard('web')->getRecallerName();
        $portal = \App\Support\Portal::sessionArea($request);
        $own = "{$shared}_{$portal}";

        // Entrada: o guard só enxerga o "lembrar de mim" deste portal
        $hadShared = $request->cookies->has($shared);
        $request->cookies->remove($shared);
        if ($request->cookies->has($own)) {
            $request->cookies->set($shared, $request->cookies->get($own));
        }

        $response = $next($request);

        // Saída: o guard enfileira o cookie com o nome padrão; grava com o nome do portal
        $jar = app('cookie');
        foreach ($jar->getQueuedCookies() as $cookie) {
            if ($cookie->getName() !== $shared) {
                continue;
            }
            $jar->unqueue($shared, $cookie->getPath());
            $jar->queue(new Cookie(
                $own, $cookie->getValue(), $cookie->getExpiresTime(), $cookie->getPath(), $cookie->getDomain(),
                $cookie->isSecure(), $cookie->isHttpOnly(), $cookie->isRaw(), $cookie->getSameSite()
            ));
        }

        // Apaga o cookie compartilhado antigo (de antes desta separação), se ainda existir
        if ($hadShared) {
            $jar->queue($jar->forget($shared));
        }

        return $response;
    }
}
