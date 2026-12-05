<?php

namespace App\Policies;

use App\Models\LegalPageVersion;
use App\Models\User;

/** CDC 6.1 version history: a published version is frozen; changes go into a new version. */
class LegalPageVersionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('legal.view');
    }

    public function view(User $user, LegalPageVersion $version): bool
    {
        return $user->can('legal.view') && LegalPagePolicy::reaches($user, $version->page);
    }

    public function create(User $user): bool
    {
        return $user->can('legal.update');
    }

    public function update(User $user, LegalPageVersion $version): bool
    {
        return ! $version->isPublished() && $user->can('legal.update') && LegalPagePolicy::reaches($user, $version->page);
    }

    public function delete(User $user, LegalPageVersion $version): bool
    {
        return $this->update($user, $version);
    }
}
