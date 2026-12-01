<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalApplication;
use App\Models\User;
use App\Support\Company;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin aprova ou recusa os pedidos de cadastro de profissionais da própria empresa
 * (o pedido de outra empresa não é encontrado: o modelo é filtrado pela empresa do admin).
 * Só a aprovação cria a conta, já ativa e ligada a esta empresa.
 */
class ProfessionalApplicationController extends Controller
{
    public function approve(ProfessionalApplication $application)
    {
        try {
            DB::transaction(function () use ($application) {
                $application = ProfessionalApplication::lockForUpdate()->findOrFail($application->id);
                if ($application->status !== ProfessionalApplication::PENDING) {
                    throw new DomainException('Este pedido já foi analisado.');
                }
                if (User::withTrashed()->where('email', $application->email)->exists()) {
                    throw new DomainException('Já existe uma conta com este e-mail. Recuse o pedido ou edite a conta existente.');
                }

                $user = new User();
                // A senha já está em hash (escolhida pelo candidato) e o hash não é refeito
                $user->forceFill([
                    'name' => $application->name,
                    'email' => $application->email,
                    'phone' => $application->phone,
                    'password' => $application->getAttributes()['password'],
                    'role' => 'professional',
                    'status' => 'active',
                    'business_id' => Company::id(),
                ])->save();

                $application->update([
                    'status' => ProfessionalApplication::APPROVED,
                    'user_id' => $user->id,
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                ]);
            });
        } catch (DomainException $e) {
            return back()->withErrors(['application' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['application' => 'Já existe uma conta com este e-mail.']);
        }

        return back()->with('success', "Cadastro de {$application->name} aprovado. Já pode entrar no app.");
    }

    public function reject(Request $request, ProfessionalApplication $application)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']], [], ['reason' => 'motivo']);

        $updated = ProfessionalApplication::whereKey($application->id)->pending()->update([
            'status' => ProfessionalApplication::REJECTED,
            'rejection_reason' => $data['reason'] ?? null,
            'decided_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        return $updated
            ? back()->with('success', "Pedido de {$application->name} recusado.")
            : back()->withErrors(['application' => 'Este pedido já foi analisado.']);
    }
}
