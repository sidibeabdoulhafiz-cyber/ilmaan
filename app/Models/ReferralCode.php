<?php

namespace App\Models;

use Database\Factories\ReferralCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * CDC 11.2: each client and partner has one code and one link to share.
 *
 * @property int $id
 * @property int $user_id
 * @property string $code
 * @property int $clicks
 * @property bool $is_active
 */
class ReferralCode extends Model
{
    /** @use HasFactory<ReferralCodeFactory> */
    use HasFactory;

    /** The code kept from a referral link until sign-up. */
    public const SESSION_KEY = 'referral_code';

    /** Set on the referrer's own browser (encrypted cookie): a sign-up from it with their code is self-referral. */
    public const DEVICE_COOKIE = 'referral_device';

    protected $fillable = ['user_id', 'code', 'clicks', 'is_active'];

    protected function casts(): array
    {
        return ['clicks' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<Referral, $this> */
    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    /** The account's code, created the first time it is needed. */
    public static function forUser(User $user): self
    {
        return self::query()->firstOrCreate(['user_id' => $user->id], ['code' => self::newCode($user->name)]);
    }

    /** "AMINA7K3": the first name, easy to say on the phone, then three characters that make it unique. */
    public static function newCode(string $name): string
    {
        $prefix = Str::of(Str::ascii($name))->upper()->replaceMatches('/[^A-Z]/', '')->substr(0, 5)->toString();
        do {
            $code = ($prefix !== '' ? $prefix : 'ILM').collect(range(1, 3))
                ->map(fn () => '23456789ABCDEFGHJKMNPQRSTUVWXYZ'[random_int(0, 30)])->join('');
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public static function normalize(?string $code): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code) ?? '');
    }

    public function link(): string
    {
        return route('referral.visit', $this->code);
    }
}
