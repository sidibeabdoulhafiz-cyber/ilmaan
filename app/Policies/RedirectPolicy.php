<?php

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;

class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('seo.view');
    }

    public function view(User $user, Redirect $redirect): bool
    {
        return $user->can('seo.view');
    }

    public function create(User $user): bool
    {
        return $user->can('seo.create');
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->can('seo.update');
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->can('seo.delete');
    }
}
