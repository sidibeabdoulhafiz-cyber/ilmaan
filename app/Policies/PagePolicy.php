<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/** Pages are site content: the « Réglages et contenus » rights apply, within the staff member's entities; like announcements, editing content is enough to add or remove a page. */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.view');
    }

    public function view(User $user, Page $page): bool
    {
        return $user->can('settings.view') && $user->canAccessEntity($page->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('settings.create') || $user->can('settings.update');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can('settings.update') && $user->canAccessEntity($page->entity_id);
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->can('settings.publish') && $user->canAccessEntity($page->entity_id);
    }

    public function delete(User $user, Page $page): bool
    {
        return ($user->can('settings.delete') || $user->can('settings.update')) && $user->canAccessEntity($page->entity_id);
    }
}
