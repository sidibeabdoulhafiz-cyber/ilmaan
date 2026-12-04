<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\User;

class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('forms.view');
    }

    public function view(User $user, Form $form): bool
    {
        return $user->can('forms.view') && $user->canAccessEntity($form->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('forms.create');
    }

    public function update(User $user, Form $form): bool
    {
        return $user->can('forms.update') && $user->canAccessEntity($form->entity_id);
    }

    public function delete(User $user, Form $form): bool
    {
        return $user->can('forms.delete') && $user->canAccessEntity($form->entity_id);
    }
}
