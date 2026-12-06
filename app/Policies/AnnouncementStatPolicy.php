<?php

namespace App\Policies;

use App\Models\AnnouncementStat;
use App\Models\User;

/** Anonymous daily totals: read by the staff who manage announcements, written only by the counter. */
class AnnouncementStatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.view');
    }

    public function view(User $user, AnnouncementStat $stat): bool
    {
        return $user->can('settings.view');
    }
}
