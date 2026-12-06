<?php

namespace App\Policies;

use App\Models\RewardGrant;
use App\Models\User;

/** Rewards come from rules only; the team validates or cancels those still pending (CDC 11.2). */
class RewardGrantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, RewardGrant $grant): bool
    {
        return $grant->user_id === $user->id || $user->can('referrals.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RewardGrant $grant): bool
    {
        return $user->can('referrals.update') && $grant->isPending();
    }

    public function delete(User $user, RewardGrant $grant): bool
    {
        return false;
    }
}
