<?php

namespace App\Policies;

use App\Models\SpaceClosure;
use App\Models\User;

/** Closed periods of a space: managed with the space itself. */
class SpaceClosurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bookings.view');
    }

    public function view(User $user, SpaceClosure $closure): bool
    {
        return $user->can('bookings.view') && $user->canAccessEntity($closure->space->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('bookings.update');
    }

    public function update(User $user, SpaceClosure $closure): bool
    {
        return $user->can('bookings.update') && $user->canAccessEntity($closure->space->entity_id);
    }

    public function delete(User $user, SpaceClosure $closure): bool
    {
        return $this->update($user, $closure);
    }
}
