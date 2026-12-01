<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Address;
use App\Support\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Instaladores da empresa (usuários com papel professional): cadastro, edição, inativação e remoção.
 */
class ProfessionalController extends Controller
{
    public function index()
    {
        $professionals = User::professionals()->latest()->paginate(10);
        // Indicados primeiro (prioridade só visual), depois por ordem de chegada
        $applications = \App\Models\ProfessionalApplication::pending()->with('referrer')
            ->orderByRaw('case when referred_by is null then 1 else 0 end')->oldest()->get();

        return view('admin.professionals.index', compact('professionals', 'applications'));
    }

    public function create()
    {
        return view('admin.professionals.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ] + Address::rules(required: false) + Address::pointRules(), [], Address::attributes());

        $professional = User::forceCreate([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'professional',
            'business_id' => Company::id(),
            'phone' => $this->digits($validated['phone'] ?? null),
            'job_title' => $validated['job_title'] ?? null,
            'avatar' => $request->hasFile('avatar') ? $request->file('avatar')->store('avatars', 'public') : null,
        ] + Address::toUserColumns(Address::normalize($validated)) + Address::point($validated));

        return redirect()->route('admin.professionals.index')
            ->with('success', 'Instalador cadastrado com sucesso!');
    }

    public function edit(User $professional)
    {
        $this->ensureOwn($professional);

        return view('admin.professionals.edit', compact('professional'));
    }

    public function update(Request $request, User $professional)
    {
        $this->ensureOwn($professional);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($professional->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['confirmed', Password::defaults()];
        }

        $validated = $request->validate($rules + Address::rules(required: false) + Address::pointRules(), [], Address::attributes());

        // Endereço (opcional): é a partida padrão do cálculo de deslocamento do profissional
        $professional->fill(Address::toUserColumns(Address::normalize($validated)))->forceFill(Address::point($validated));
        $professional->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $this->digits($validated['phone'] ?? null),
            'job_title' => $validated['job_title'] ?? null,
            // Inativo: some das opções de agendamento/atribuição; compromissos já marcados são mantidos
            'status' => $validated['status'],
        ]);

        if ($request->filled('password')) {
            $professional->password = Hash::make($request->password);
        }
        $professional->save();

        return redirect()->route('admin.professionals.index')
            ->with('success', 'Instalador atualizado com sucesso!');
    }

    public function destroy(User $professional)
    {
        $this->ensureOwn($professional);
        $professional->delete();

        return redirect()->route('admin.professionals.index')
            ->with('success', 'Instalador removido com sucesso!');
    }

    /** O profissional precisa ser da empresa do admin (o ID na URL não basta). */
    public function destroyAvatar(User $professional)
    {
        $this->ensureOwn($professional);
        \App\Http\Controllers\AvatarController::remove($professional);

        return back()->with('success', "Foto de {$professional->name} removida.");
    }

    private function ensureOwn(User $professional): void
    {
        abort_unless($professional->isProfessional() && $professional->worksAt(Company::id()), 404);
    }

    private function digits(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits === '' ? null : $digits;
    }
}
