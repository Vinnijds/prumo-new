<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = User::customersOfCurrentBusiness();

        // Busca por nome ou telefone (backend, paginada)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                  ->orWhereLike('phone', "%{$search}%");
            });
        }

        $clientes = $query->orderBy('name')->paginate(10)->withQueryString();
        return view('admin.customers.index', compact('clientes'));
    }

    /**
     * Cliente esqueceu o PIN: apaga o atual; no próximo acesso pelo telefone ele cria outro.
     * Só clientes da própria empresa (o ID de outra empresa dá 404).
     */
    public function resetPin(int $customer)
    {
        $user = User::customersOfCurrentBusiness()->findOrFail($customer);
        $user->forceFill(['password' => \Illuminate\Support\Str::random(40), 'pin_set_at' => null])->save();
        \Illuminate\Support\Facades\Log::info("PIN do cliente ID {$user->id} redefinido pelo admin ID " . auth()->id());

        return back()->with('success', "PIN de {$user->name} redefinido. No próximo acesso, o cliente cria um novo.");
    }
}
