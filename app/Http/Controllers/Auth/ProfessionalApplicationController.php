<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalApplication;
use App\Models\User;
use App\Support\Company;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Pedido de cadastro do profissional, feito no endereço da empresa (a empresa vem do endereço ou da
 * escolha feita antes do login, nunca do formulário). Fica pendente até um admin da empresa aprovar.
 */
class ProfessionalApplicationController extends Controller
{
    public function create()
    {
        return view('auth.professional-apply', ['business' => Company::business(), 'code' => request()->query('indicacao')]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'message' => ['nullable', 'string', 'max:1000'],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ], [], ['name' => 'nome', 'phone' => 'telefone', 'password' => 'senha', 'message' => 'apresentação', 'referral_code' => 'código de indicação']);

        // Indicação: só código atual de admin/profissional ativo desta empresa. Não aprova nada, só identifica.
        $referrer = null;
        if (filled($data['referral_code'] ?? null)) {
            $referrer = \App\Http\Controllers\ReferralCodeController::referrer($data['referral_code'], Company::id());
            if (!$referrer) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['referral_code' => 'Código de indicação inválido ou desativado. Confira com quem indicou ou envie sem código.']);
            }
        }

        // Mesmo e-mail de uma conta existente: não cria outra (a mesma regra do cadastro feito pelo admin)
        if (User::withTrashed()->where('email', $data['email'])->exists()) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Este e-mail já tem uma conta. Se ela é sua, entre pela Área do Profissional.']);
        }

        $existing = ProfessionalApplication::where('email', $data['email'])->first();
        if ($existing?->status === ProfessionalApplication::PENDING) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Já recebemos um pedido com este e-mail. Aguarde a análise da empresa.']);
        }

        $fields = [
            'name' => $data['name'],
            'phone' => preg_replace('/\D/', '', $data['phone']),
            'password' => $data['password'],
            'message' => $data['message'] ?? null,
            'referred_by' => $referrer?->id,
            'status' => ProfessionalApplication::PENDING,
            'rejection_reason' => null, 'decided_by' => null, 'decided_at' => null, 'user_id' => null,
        ];

        try {
            // Pedido recusado antes: o candidato pode pedir de novo (volta para análise)
            $existing ? $existing->update($fields) : ProfessionalApplication::create($fields + ['email' => $data['email']]);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Já recebemos um pedido com este e-mail. Aguarde a análise da empresa.']);
        }

        return redirect()->route('app.professional.login.page')
            ->with('success', 'Pedido de cadastro enviado! A empresa vai conferir os seus dados. Depois de aprovado, entre aqui com o seu e-mail e senha.');
    }
}
