<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;

/**
 * O instalador só vê e atualiza as visitas atribuídas a ele, na empresa onde trabalha.
 * O admin gerencia todas as visitas da própria empresa. (O modelo já vem filtrado pela empresa
 * da requisição; a empresa é conferida de novo aqui para não depender só desse filtro.)
 */
class VisitPolicy
{
    public function view(User $user, Visit $visit): bool
    {
        return $user->worksAt($visit->business_id) && ($user->isAdmin() || $visit->professional_id === $user->id);
    }

    public function work(User $user, Visit $visit): bool
    {
        return $user->isProfessional() && $user->worksAt($visit->business_id) && $visit->professional_id === $user->id;
    }

    public function manage(User $user, Visit $visit): bool
    {
        return $user->isAdmin() && $user->worksAt($visit->business_id);
    }
}
