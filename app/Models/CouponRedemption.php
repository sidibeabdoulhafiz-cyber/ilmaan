<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One use of a promo code, recorded when the client accepts the quote.
 *
 * @property int $id
 * @property int $coupon_id
 * @property int $user_id
 * @property int $quote_id
 * @property int $discount
 */
class CouponRedemption extends Model
{
    protected $fillable = ['coupon_id', 'user_id', 'quote_id', 'discount'];

    protected function casts(): array
    {
        return ['discount' => 'integer'];
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
