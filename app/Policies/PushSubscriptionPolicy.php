<?php

namespace App\Policies;

use App\Models\PushSubscription;
use App\Models\User;

/** CDC 13.2: a device subscription belongs to its owner; the team only sees counts (campaigns rights). */
class PushSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, PushSubscription $record): bool
    {
        return $record->user_id === $user->id || $user->can('campaigns.view');
    }

    public function delete(User $user, PushSubscription $record): bool
    {
        return $record->user_id === $user->id;
    }
}
