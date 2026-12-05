<?php

namespace App\Actions\Billing;

use App\Enums\QuoteStatus;
use App\Models\Coupon;
use App\Models\Quote;
use App\Support\CouponEligibility;
use Illuminate\Validation\ValidationException;

/** The client adds a promo code to a quote awaiting their answer; the total is recomputed on the server. */
class ApplyCoupon
{
    public function __invoke(Quote $quote, ?string $code): Quote
    {
        if ($quote->status !== QuoteStatus::Sent || $quote->isExpired()) {
            throw ValidationException::withMessages(['code' => 'Ce devis ne peut plus être modifié.']);
        }
        $coupon = Coupon::findByCode($code);
        if ($coupon === null) {
            throw ValidationException::withMessages(['code' => 'Ce code est inconnu.']);
        }
        $quote->setRelation('coupon', $coupon);
        if (($refusal = CouponEligibility::refusal($coupon, $quote)) !== null) {
            throw ValidationException::withMessages(['code' => $refusal]);
        }

        $quote->coupon()->associate($coupon);
        $quote->recalculate();

        return $quote;
    }
}
