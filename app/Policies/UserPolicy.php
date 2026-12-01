<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function updateProfile(User $auth, User $target): bool
    {
        return $auth->id === $target->id;
    }
}
