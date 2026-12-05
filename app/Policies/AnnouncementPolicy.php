<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

/** Announcements are site content: the settings rights apply. One shown on every site is reserved to staff who see them all. */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.view');
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $user->can('settings.view') && $this->inScope($user, $announcement);
    }

    public function create(User $user): bool
    {
        return $user->can('settings.create') || $user->can('settings.update');
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->can('settings.update') && $this->inScope($user, $announcement);
    }

    public function publish(User $user, Announcement $announcement): bool
    {
        return $user->can('settings.publish') && $this->inScope($user, $announcement);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return ($user->can('settings.delete') || $user->can('settings.update')) && $this->inScope($user, $announcement);
    }

    private function inScope(User $user, Announcement $announcement): bool
    {
        return $announcement->entity_id === null ? $user->accessibleEntityIds() === null : $user->canAccessEntity($announcement->entity_id);
    }
}
