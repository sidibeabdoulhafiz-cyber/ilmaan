<?php

namespace App\Policies;

use App\Models\Consent;
use App\Models\User;

/** The consent log is append-only: the contact changes it, the team reads it. */
class ConsentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, Consent $consent): bool
    {
        return $consent->user_id === $user->id || $user->can('campaigns.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Consent $consent): bool
    {
        return false;
    }

    public function delete(User $user, Consent $consent): bool
    {
        return false;
    }
}
