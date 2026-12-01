<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCorrectPort
{
    /**
     * Garante que a requisição está na porta correta para o serviço.
     *
     * Uso: middleware('port:admin') ou middleware('port:app')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $service): Response
    {
        if (app()->environment('testing')) {
            return $next($request);
        }

        // Local: pela porta. Online: pelo caminho (ver App\Support\Portal)
        if (in_array($service, ['admin', 'app'], true) && \App\Support\Portal::current($request) !== $service) {
            abort(404);
        }

        return $next($request);
    }
}
