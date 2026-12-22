<?php

namespace App\Policies;

use App\Enums\SystemRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === SystemRole::Admin;
    }
}
