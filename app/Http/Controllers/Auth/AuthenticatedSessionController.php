<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // Apenas administradores podem logar pelo site web
        if (!$user->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Acesso restrito a administradores. Use o aplicativo para acessar.',
            ])->onlyInput('email');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Sair. Encerra só a sessão da área de onde veio (admin, instalador ou cliente: cada uma tem
     * o próprio cookie): o painel volta ao login do admin; o app, ao site da empresa.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $area = \App\Support\Portal::sessionArea($request);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($area === 'admin' ? '/login' : '/');
    }
}
