<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function assignRole(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->can('roles.manage') && $actor->isNot($target);
    }

    public function changeStatus(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->can('users.manage') && $actor->isNot($target);
    }
}
