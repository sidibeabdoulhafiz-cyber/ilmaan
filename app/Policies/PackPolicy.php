<?php

namespace App\Policies;

use App\Models\Pack;
use App\Models\User;

class PackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('packs.view');
    }

    public function view(User $user, Pack $pack): bool
    {
        return $user->can('packs.view') && $user->canAccessEntity($pack->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('packs.create');
    }

    public function update(User $user, Pack $pack): bool
    {
        return $user->can('packs.update') && $user->canAccessEntity($pack->entity_id);
    }

    public function delete(User $user, Pack $pack): bool
    {
        return $user->can('packs.delete') && $user->canAccessEntity($pack->entity_id);
    }
}
