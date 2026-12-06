<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\CouponType;
use App\Support\Money;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * CDC 11.1: a promo code. Scope: one entity (or all) and optionally some packs.
 *
 * @property int $id
 * @property string $code
 * @property string|null $label
 * @property int|null $entity_id
 * @property CouponType $type
 * @property int $value
 * @property string|null $free_service
 * @property int|null $min_amount
 * @property bool $first_order_only
 * @property Audience $audience
 * @property int|null $partner_tier_id
 * @property int|null $user_id
 * @property int|null $max_uses
 * @property int $max_uses_per_client
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 */
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['audience' => 'all'];

    protected $fillable = [
        'code', 'label', 'entity_id', 'type', 'value', 'free_service', 'min_amount', 'first_order_only', 'audience', 'partner_tier_id', 'user_id',
        'max_uses', 'max_uses_per_client', 'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'min_amount' => 'integer',
            'first_order_only' => 'boolean',
            'audience' => Audience::class,
            'max_uses' => 'integer',
            'max_uses_per_client' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (Coupon $coupon) => $coupon->code = self::normalize($coupon->code));
    }

    /** Codes are compared without case or spaces: " promo10 " is PROMO10. */
    public static function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $code) ?? '');
    }

    public static function findByCode(?string $code): ?self
    {
        $code = self::normalize($code);

        return $code === '' ? null : self::query()->where('code', $code)->first();
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsToMany<Pack, $this> */
    public function packs(): BelongsToMany
    {
        return $this->belongsToMany(Pack::class);
    }

    /** @return BelongsTo<PartnerTier, $this> */
    public function partnerTier(): BelongsTo
    {
        return $this->belongsTo(PartnerTier::class);
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /** The discount on a subtotal, never more than the subtotal. A free service is a line, not money off. */
    public function discountOn(int $subtotal): int
    {
        return match ($this->type) {
            CouponType::Percent => min($subtotal, (int) round($subtotal * min(100, $this->value) / 100)),
            CouponType::Fixed => min($subtotal, $this->value),
            CouponType::FreeService => 0,
        };
    }

    /** "−10 %", "−5 000 FCFA" or the offered service, for the client. */
    public function benefit(): string
    {
        return match ($this->type) {
            CouponType::Percent => '−'.$this->value.' %',
            CouponType::Fixed => '−'.Money::fcfa($this->value),
            CouponType::FreeService => 'Offert : '.$this->free_service,
        };
    }
}
