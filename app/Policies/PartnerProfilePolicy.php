<?php

namespace App\Policies;

use App\Models\PartnerProfile;
use App\Models\User;

/** The partner sees their own profile; the administrator (referral rights) approves, suspends and edits. */
class PartnerProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, PartnerProfile $profile): bool
    {
        return $profile->user_id === $user->id || $user->can('referrals.view');
    }

    public function create(User $user): bool
    {
        return $user->can('referrals.create');
    }

    public function update(User $user, PartnerProfile $profile): bool
    {
        return $user->can('referrals.update');
    }

    public function delete(User $user, PartnerProfile $profile): bool
    {
        return false; // suspended, never deleted: the referrals stay attributed
    }
}
