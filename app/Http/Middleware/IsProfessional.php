<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Área do instalador no app (papel professional).
 */
class IsProfessional
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect(\App\Support\Portal::loginUrl($request));
        }

        if (!auth()->user()->isProfessional()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect(\App\Support\Portal::loginUrl($request))->withErrors([
                'phone' => 'Acesso restrito aos profissionais da empresa.',
            ]);
        }

        return $next($request);
    }
}
