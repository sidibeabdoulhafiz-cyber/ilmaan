<?php

namespace App\Policies;

use App\Models\Space;
use App\Models\User;

/** CDC 9.4: spaces and services, within the staff member's entities. */
class SpacePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bookings.view');
    }

    public function view(User $user, Space $space): bool
    {
        return $user->can('bookings.view') && $user->canAccessEntity($space->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('bookings.create');
    }

    public function update(User $user, Space $space): bool
    {
        return $user->can('bookings.update') && $user->canAccessEntity($space->entity_id);
    }

    public function publish(User $user, Space $space): bool
    {
        return $user->can('bookings.publish') && $user->canAccessEntity($space->entity_id);
    }

    /** A space with bookings stays: unpublish it instead. */
    public function delete(User $user, Space $space): bool
    {
        return $user->can('bookings.delete') && $user->canAccessEntity($space->entity_id) && ! $space->bookings()->exists();
    }
}
