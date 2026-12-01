<?php

namespace App\Http\Middleware;

use App\Support\Company;
use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Carrega a empresa do sistema no início de cada requisição (ver App\Support\Company) e desconecta
 * contas que não são dela. O banco de produção ainda guarda contas de outras empresas (época da
 * plataforma): nenhuma delas entra no sistema, nem por sessão aberta, nem pelo "lembrar de mim".
 */
class ResolveCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        Company::forget();

        try {
            $companyId = Company::id();
        } catch (\Illuminate\Database\QueryException $e) {
            // Banco indisponível ou sem migrations: segue sem empresa (e sem acesso a dados dela)
            $companyId = null;
        }

        $user = $request->user();

        if ($user && (!$companyId || (int) $user->business_id !== $companyId)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect(Portal::loginUrl($request))->withErrors([
                $user->isCustomer() ? 'phone' : 'email' => 'Este acesso não pertence a esta empresa.',
            ]);
        }

        return $next($request);
    }
}
