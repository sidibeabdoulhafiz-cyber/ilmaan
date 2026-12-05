<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;

/** Promo codes belong to quoting: the quote rights apply. A code for every entity is reserved to staff who see them all. */
class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quotes.view');
    }

    public function view(User $user, Coupon $coupon): bool
    {
        return $user->can('quotes.view') && $this->inScope($user, $coupon);
    }

    public function create(User $user): bool
    {
        return $user->can('quotes.create');
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $user->can('quotes.update') && $this->inScope($user, $coupon);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $user->can('quotes.delete') && $this->inScope($user, $coupon) && ! $coupon->redemptions()->exists();
    }

    private function inScope(User $user, Coupon $coupon): bool
    {
        return $coupon->entity_id === null ? $user->accessibleEntityIds() === null : $user->canAccessEntity($coupon->entity_id);
    }
}
