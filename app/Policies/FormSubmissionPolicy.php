<?php

namespace App\Policies;

use App\Models\FormSubmission;
use App\Models\User;

class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('forms.view');
    }

    public function view(User $user, FormSubmission $submission): bool
    {
        return $user->can('forms.view') && $user->canAccessEntity($submission->entity_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FormSubmission $submission): bool
    {
        return $user->can('forms.update') && $user->canAccessEntity($submission->entity_id);
    }

    public function delete(User $user, FormSubmission $submission): bool
    {
        return $user->can('forms.delete') && $user->canAccessEntity($submission->entity_id);
    }
}
