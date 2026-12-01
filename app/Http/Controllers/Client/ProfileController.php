<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\Address;
use App\Support\Company;
use Illuminate\Http\Request;

/**
 * Perfil do cliente no app. O endereço cadastral preenche novas solicitações;
 * alterá-lo não muda o endereço de solicitações já feitas.
 */
class ProfileController extends Controller
{
    public function index()
    {
        return view('client.profile.index');
    }

    public function edit()
    {
        return view('client.profile.edit', ['askAddress' => true]);
    }

    public function update(Request $request)
    {
        $askAddress = true; // endereço usado para preencher novas solicitações

        $rules = ['name' => 'required|string|max:255'];
        if ($askAddress) {
            $rules += Address::rules(required: false) + Address::pointRules();
        }
        $validated = $request->validate($rules, [], Address::attributes());

        $user = auth()->user();
        $this->authorize('updateProfile', $user);

        $user->name = $validated['name'];
        if ($askAddress) {
            $user->fill(Address::toUserColumns(Address::normalize($validated)))->forceFill(Address::point($validated));
        }
        $user->save();

        return redirect()->route('app.profile')->with('success', 'Perfil atualizado com sucesso!');
    }
}
