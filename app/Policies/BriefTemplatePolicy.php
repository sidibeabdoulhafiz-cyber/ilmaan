<?php

namespace App\Policies;

use App\Models\BriefTemplate;
use App\Models\User;

class BriefTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('briefs.update');
    }

    public function view(User $user, BriefTemplate $template): bool
    {
        return $user->can('briefs.update') && $user->canAccessEntity($template->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('briefs.create');
    }

    public function update(User $user, BriefTemplate $template): bool
    {
        return $user->can('briefs.update') && $user->canAccessEntity($template->entity_id);
    }

    public function delete(User $user, BriefTemplate $template): bool
    {
        return $user->can('briefs.delete') && $user->canAccessEntity($template->entity_id);
    }
}
