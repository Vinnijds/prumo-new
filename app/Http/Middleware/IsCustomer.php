<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsCustomer
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect(\App\Support\Portal::loginUrl($request));
        }

        if (!auth()->user()->isCustomer()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect(\App\Support\Portal::loginUrl($request))->withErrors([
                'phone' => 'Acesso restrito apenas para clientes.',
            ]);
        }

        return $next($request);
    }
}
