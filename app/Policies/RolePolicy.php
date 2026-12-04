<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('roles.update') && ! $role->isProtected();
    }

    // CDC 3.1: the Administrator role can never be deleted.
    public function delete(User $user, Role $role): bool
    {
        return ! $role->isProtected() && $user->can('roles.delete');
    }
}
