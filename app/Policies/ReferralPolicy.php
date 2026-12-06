<?php

namespace App\Policies;

use App\Models\Referral;
use App\Models\User;

/** Referrals are recorded at sign-up and kept as the fraud log (CDC 11.2): never created or deleted by hand. */
class ReferralPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, Referral $referral): bool
    {
        return $referral->referrer_id === $user->id || $user->can('referrals.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Referral $referral): bool
    {
        return $user->can('referrals.update');
    }

    public function delete(User $user, Referral $referral): bool
    {
        return false;
    }
}
