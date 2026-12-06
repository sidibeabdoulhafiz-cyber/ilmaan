<?php

namespace App\Policies;

use App\Models\PushMessage;
use App\Models\User;

/** CDC 13.2: push notifications are reserved to the "campaigns" rights (administrator by default). */
class PushMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, PushMessage $record): bool
    {
        return $user->can('campaigns.view');
    }

    public function create(User $user): bool
    {
        return $user->can('campaigns.create');
    }

    public function update(User $user, PushMessage $record): bool
    {
        return $user->can('campaigns.update');
    }

    public function delete(User $user, PushMessage $record): bool
    {
        return $user->can('campaigns.delete');
    }
}
