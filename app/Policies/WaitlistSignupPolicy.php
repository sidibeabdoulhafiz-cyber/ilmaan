<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WaitlistSignup;

class WaitlistSignupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('waitlist.view');
    }

    public function view(User $user, WaitlistSignup $signup): bool
    {
        return $user->can('waitlist.view') && $user->canAccessEntity($signup->entity_id);
    }

    public function delete(User $user, WaitlistSignup $signup): bool
    {
        return $user->can('waitlist.delete') && $user->canAccessEntity($signup->entity_id);
    }
}
