<?php

namespace App\Models;

use Database\Factories\PartnerTierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * CDC 11.3: a tier (for example Bronze, Argent, Or) reached with a number of validated referrals.
 *
 * @property int $id
 * @property string $name
 * @property int $min_referrals
 * @property string|null $perks
 */
class PartnerTier extends Model
{
    /** @use HasFactory<PartnerTierFactory> */
    use HasFactory;

    protected $fillable = ['name', 'min_referrals', 'perks'];

    protected function casts(): array
    {
        return ['min_referrals' => 'integer'];
    }

    /** The highest tier reached with this many validated referrals. */
    public static function reachedWith(int $validated): ?self
    {
        return self::query()->where('min_referrals', '<=', $validated)->orderByDesc('min_referrals')->first();
    }

    /** The next tier to reach, if any. */
    public static function nextAfter(int $validated): ?self
    {
        return self::query()->where('min_referrals', '>', $validated)->orderBy('min_referrals')->first();
    }
}
