<?php

namespace App\Support;

use App\Enums\Audience;
use App\Models\PartnerProfile;
use App\Models\PartnerTier;

/**
 * CDC 11.1 and 11.3: whether a reward rule or promo code reserved to clients, partners or a partner tier
 * applies to an account.
 */
final class PartnerAudience
{
    /**
     * @param  bool  $exactTier  reward rules pay "at" a tier (each tier its own rate); promo codes unlock "from" a tier
     */
    public static function matches(Audience $audience, ?int $tierId, ?PartnerProfile $partner, ?int $validated = null, bool $exactTier = true): bool
    {
        return match ($audience) {
            Audience::All => true,
            Audience::Clients => $partner === null,
            Audience::Partners => $partner !== null && self::tierMatches($tierId, $partner, $validated, $exactTier),
        };
    }

    private static function tierMatches(?int $tierId, PartnerProfile $partner, ?int $validated, bool $exactTier): bool
    {
        if ($tierId === null) {
            return true;
        }

        $reached = PartnerTier::reachedWith($validated ?? $partner->validatedReferrals());
        if ($reached === null) {
            return false;
        }
        if ($exactTier) {
            return $reached->id === $tierId;
        }

        $required = PartnerTier::query()->find($tierId);

        return $required !== null && $reached->min_referrals >= $required->min_referrals;
    }
}
