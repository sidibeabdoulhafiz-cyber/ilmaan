<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserActivity;

/** CDC 13: activity counters are written by the application only; the team may read them (campaigns rights). */
class UserActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, UserActivity $record): bool
    {
        return $user->can('campaigns.view');
    }
}
