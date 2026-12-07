<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

/** The change log is read by those who manage the team, and nobody can edit or delete it (D058). */
class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ActivityLog $activityLog): bool
    {
        return false;
    }

    public function delete(User $user, ActivityLog $activityLog): bool
    {
        return false;
    }
}
