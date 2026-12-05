<?php

namespace App\Policies;

use App\Models\PackCategory;
use App\Models\User;

/** Categories are part of the pack catalogue: same permissions as packs. */
class PackCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('packs.view');
    }

    public function view(User $user, PackCategory $category): bool
    {
        return $user->can('packs.view') && $user->canAccessEntity($category->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('packs.create');
    }

    public function update(User $user, PackCategory $category): bool
    {
        return $user->can('packs.update') && $user->canAccessEntity($category->entity_id);
    }

    public function delete(User $user, PackCategory $category): bool
    {
        return $user->can('packs.delete') && $user->canAccessEntity($category->entity_id);
    }
}
