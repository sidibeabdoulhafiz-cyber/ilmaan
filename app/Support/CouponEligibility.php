<?php

namespace App\Support;

use App\Enums\Audience;
use App\Enums\QuoteStatus;
use App\Models\Coupon;
use App\Models\PartnerProfile;
use App\Models\Quote;

/** CDC 11.1: every condition of a promo code, checked on the server for one quote. */
final class CouponEligibility
{
    /** Why the code cannot be used on this quote, or null when it can. */
    public static function refusal(Coupon $coupon, Quote $quote): ?string
    {
        $subtotal = $quote->subtotal();

        return match (true) {
            ! $coupon->is_active, $coupon->starts_at?->isFuture() === true, $coupon->ends_at?->isPast() === true => 'Ce code n’est pas valable en ce moment.',
            $coupon->user_id !== null && $coupon->user_id !== $quote->user_id => 'Ce code est personnel.',
            $coupon->audience !== Audience::All && ! PartnerAudience::matches($coupon->audience, $coupon->partner_tier_id, PartnerProfile::activeFor($quote->user_id), exactTier: false) => 'Ce code est réservé à un autre public.',
            $coupon->entity_id !== null && $coupon->entity_id !== $quote->entity_id => 'Ce code ne s’applique pas à cette prestation.',
            $coupon->packs()->exists() && ! $coupon->packs()->whereKey($quote->pack_id)->exists() => 'Ce code ne s’applique pas à ce pack.',
            $coupon->min_amount !== null && $subtotal < $coupon->min_amount => 'Ce code demande un devis d’au moins '.Money::fcfa($coupon->min_amount).'.',
            $coupon->first_order_only && self::hasOrdered($quote) => 'Ce code est réservé à une première commande.',
            $coupon->max_uses !== null && $coupon->redemptions()->where('quote_id', '!=', $quote->id)->count() >= $coupon->max_uses => 'Ce code a déjà été utilisé autant de fois que prévu.',
            $coupon->redemptions()->where('user_id', $quote->user_id)->where('quote_id', '!=', $quote->id)->count() >= max(1, $coupon->max_uses_per_client) => 'Vous avez déjà utilisé ce code.',
            default => null,
        };
    }

    private static function hasOrdered(Quote $quote): bool
    {
        return Quote::query()->where('user_id', $quote->user_id)->whereKeyNot($quote->id)
            ->where('status', QuoteStatus::Accepted->value)->exists();
    }
}
