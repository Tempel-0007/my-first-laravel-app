<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the account list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isHr();
    }

    /**
     * Determine whether the user can create accounts.
     */
    public function create(User $user): bool
    {
        return $user->isHr();
    }

    /**
     * Determine whether the user can activate or deactivate an account.
     */
    public function manage(User $user, User $account): bool
    {
        if ($user->is($account)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $account->role !== Role::SuperAdmin;
    }
}
