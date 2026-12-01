<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Liga ou desliga o modo escuro do usuário logado. Vale só para ele e fica salvo entre os acessos.
 */
class DarkModeController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->user()->forceFill(['dark_mode' => $request->boolean('dark_mode')])->save();

        return $request->expectsJson() ? response()->noContent() : back();
    }
}
