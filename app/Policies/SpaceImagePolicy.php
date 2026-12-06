<?php

namespace App\Policies;

use App\Models\SpaceImage;
use App\Models\User;

/** Photos of a space: managed with the space itself. */
class SpaceImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bookings.view');
    }

    public function view(User $user, SpaceImage $image): bool
    {
        return $user->can('bookings.view') && $user->canAccessEntity($image->space->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('bookings.update');
    }

    public function update(User $user, SpaceImage $image): bool
    {
        return $user->can('bookings.update') && $user->canAccessEntity($image->space->entity_id);
    }

    public function delete(User $user, SpaceImage $image): bool
    {
        return $this->update($user, $image);
    }
}
