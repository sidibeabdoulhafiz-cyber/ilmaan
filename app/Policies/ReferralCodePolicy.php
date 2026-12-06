<?php

namespace App\Policies;

use App\Models\ReferralCode;
use App\Models\User;

/** The owner shares their code; the team may deactivate one. Codes are created by the system only. */
class ReferralCodePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, ReferralCode $code): bool
    {
        return $code->user_id === $user->id || $user->can('referrals.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ReferralCode $code): bool
    {
        return $user->can('referrals.update');
    }

    public function delete(User $user, ReferralCode $code): bool
    {
        return false;
    }
}
