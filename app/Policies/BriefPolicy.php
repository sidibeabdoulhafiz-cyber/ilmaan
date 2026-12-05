<?php

namespace App\Policies;

use App\Models\Brief;
use App\Models\User;

/** The client edits or deletes only their own draft; staff read briefs of their entities. */
class BriefPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('briefs.view');
    }

    public function view(User $user, Brief $brief): bool
    {
        return $brief->user_id === $user->id
            || ($user->can('briefs.view') && $user->canAccessEntity($brief->entity_id));
    }

    /** Filling the brief: owner only, while it is a draft (even the administrator cannot answer for a client). */
    public function update(User $user, Brief $brief): bool
    {
        return $brief->user_id === $user->id && $brief->isEditable();
    }

    public function validate(User $user, Brief $brief): bool
    {
        return $user->can('briefs.update') && $user->canAccessEntity($brief->entity_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    /** The client may throw away their own unsent draft; a sent brief is kept (it opened a quote and a project). */
    public function delete(User $user, Brief $brief): bool
    {
        return $brief->user_id === $user->id && $brief->isEditable();
    }
}
