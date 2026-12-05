<?php

namespace App\Policies;

use App\Models\LogoBandItem;
use App\Models\User;

/** Client and partner logos are part of the showcase: the portfolio rights apply, within the staff member's entities. */
class LogoBandItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portfolio.view');
    }

    public function view(User $user, LogoBandItem $item): bool
    {
        return $user->can('portfolio.view') && $this->inScope($user, $item);
    }

    public function create(User $user): bool
    {
        return $user->can('portfolio.create');
    }

    public function update(User $user, LogoBandItem $item): bool
    {
        return $user->can('portfolio.update') && $this->inScope($user, $item);
    }

    public function publish(User $user, LogoBandItem $item): bool
    {
        return $user->can('portfolio.publish') && $this->inScope($user, $item);
    }

    public function delete(User $user, LogoBandItem $item): bool
    {
        return $user->can('portfolio.delete') && $this->inScope($user, $item);
    }

    /** A logo not yet attached to an entity is open to whoever may create one; otherwise one of its entities must be the staff member's. */
    private function inScope(User $user, LogoBandItem $item): bool
    {
        $ids = $item->entities()->pluck('entities.id');

        return $ids->isEmpty() || $ids->contains(fn (int $id): bool => $user->canAccessEntity($id));
    }
}
