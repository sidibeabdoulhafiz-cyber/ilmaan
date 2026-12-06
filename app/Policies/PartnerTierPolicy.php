<?php

namespace App\Policies;

use App\Models\PartnerTier;
use App\Models\User;

/** CDC 11.3: managed with the referral rights. */
class PartnerTierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, PartnerTier $record): bool
    {
        return $user->can('referrals.view');
    }

    public function create(User $user): bool
    {
        return $user->can('referrals.create');
    }

    public function update(User $user, PartnerTier $record): bool
    {
        return $user->can('referrals.update');
    }

    public function delete(User $user, PartnerTier $record): bool
    {
        return $user->can('referrals.delete');
    }
}
