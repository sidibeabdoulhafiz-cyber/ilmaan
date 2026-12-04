<?php

namespace App\Policies;

use App\Models\Entity;
use App\Models\User;

class EntityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('entities.view');
    }

    public function view(User $user, Entity $entity): bool
    {
        return $user->can('entities.view') && $user->canAccessEntity($entity->id);
    }

    public function create(User $user): bool
    {
        return $user->can('entities.create') && $user->accessibleEntityIds() === null;
    }

    public function update(User $user, Entity $entity): bool
    {
        return $user->can('entities.update') && $user->canAccessEntity($entity->id);
    }

    public function delete(User $user, Entity $entity): bool
    {
        return ! $entity->is_portal && $user->can('entities.delete') && $user->canAccessEntity($entity->id);
    }
}
