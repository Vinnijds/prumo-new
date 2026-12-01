<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ServiceRequest;

/**
 * Solicitações: o admin gerencia as da própria empresa; o cliente acompanha (e pode cancelar) as suas;
 * o profissional envolvido troca anotações com a empresa e publica atualizações para o cliente.
 */
class ServiceRequestPolicy
{
    public function manage(User $user, ServiceRequest $request): bool
    {
        return $user->isAdmin() && $user->worksAt($request->business_id);
    }

    /**
     * Equipe envolvida, que lê e escreve anotações internas e publica atualizações para o cliente:
     * o admin da empresa ou o profissional ativo com alguma visita (em qualquer situação) nesta solicitação.
     */
    public function collaborate(User $user, ServiceRequest $request): bool
    {
        if (!$user->worksAt($request->business_id)) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isProfessional() && $user->status === 'active' && $request->visits()->where('professional_id', $user->id)->exists());
    }

    public function view(User $user, ServiceRequest $request): bool
    {
        return $user->isCustomer() && $request->customer_id === $user->id && $user->business_id === $request->business_id;
    }
}
