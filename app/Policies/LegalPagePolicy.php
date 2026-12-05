<?php

namespace App\Policies;

use App\Models\LegalPage;
use App\Models\User;

/** Group texts (no entity) need access to every entity; an entity addition needs access to that entity. */
class LegalPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('legal.view');
    }

    public function view(User $user, LegalPage $page): bool
    {
        return $user->can('legal.view') && self::reaches($user, $page);
    }

    public function create(User $user): bool
    {
        return $user->can('legal.create');
    }

    public function update(User $user, LegalPage $page): bool
    {
        return $user->can('legal.update') && self::reaches($user, $page);
    }

    public function publish(User $user, LegalPage $page): bool
    {
        return $user->can('legal.publish') && self::reaches($user, $page);
    }

    /** Group pages are fixed (one per key): never deleted, only entity additions are. */
    public function delete(User $user, LegalPage $page): bool
    {
        return $page->entity_id !== null && $user->can('legal.delete') && self::reaches($user, $page);
    }

    public static function reaches(User $user, LegalPage $page): bool
    {
        return $page->entity_id === null ? $user->accessibleEntityIds() === null : $user->canAccessEntity($page->entity_id);
    }
}
