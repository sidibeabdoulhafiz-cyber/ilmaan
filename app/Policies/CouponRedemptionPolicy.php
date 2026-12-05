<?php

namespace App\Policies;

use App\Models\CouponRedemption;
use App\Models\User;

/** Uses of a code are a record: read only, never edited by hand. */
class CouponRedemptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quotes.view');
    }

    public function view(User $user, CouponRedemption $redemption): bool
    {
        return $user->can('quotes.view') && $user->canAccessEntity($redemption->quote->entity_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, CouponRedemption $redemption): bool
    {
        return false;
    }

    public function delete(User $user, CouponRedemption $redemption): bool
    {
        return false;
    }
}
