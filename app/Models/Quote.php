<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $number
 * @property int $entity_id
 * @property int $user_id
 * @property int|null $pack_id
 * @property int|null $coupon_id
 * @property QuoteStatus $status
 * @property Carbon|null $valid_until
 * @property int $deposit_percent
 * @property int $total
 * @property int $discount
 * @property string|null $notes
 * @property Carbon|null $sent_at
 * @property Carbon|null $accepted_at
 */
class Quote extends Model
{
    /** @use HasFactory<QuoteFactory> */
    use HasFactory;

    protected $fillable = ['number', 'entity_id', 'user_id', 'pack_id', 'coupon_id', 'status', 'valid_until', 'deposit_percent', 'total', 'discount', 'notes', 'sent_at', 'accepted_at'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'total' => 'integer',
            'discount' => 'integer',
            'deposit_percent' => 'integer',
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasOne<CouponRedemption, $this> */
    public function redemption(): HasOne
    {
        return $this->hasOne(CouponRedemption::class);
    }

    /** @return HasMany<QuoteLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('sort_order');
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Total always recomputed on the server from the lines, less the promo code (CDC 11.1, 12). */
    public function recalculate(): void
    {
        $subtotal = (int) $this->lines()->get()->sum(fn (QuoteLine $l) => $l->quantity * $l->unit_price);
        $this->discount = $this->coupon?->discountOn($subtotal) ?? 0;
        $this->total = $subtotal - $this->discount;
        $this->save();
    }

    /** The lines' sum, before the promo code. */
    public function subtotal(): int
    {
        return $this->total + $this->discount;
    }

    /** Takes the promo code off and recomputes the total. */
    public function removeCoupon(): void
    {
        $this->coupon()->dissociate();
        $this->recalculate();
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }
}
