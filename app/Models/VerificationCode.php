<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The live email code of an account (CDC 13): only its keyed hash is stored.
 *
 * @property int $id
 * @property int $user_id
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 */
class VerificationCode extends Model
{
    public const DIGITS = 6;

    /** CDC 4 defaults, editable in the admin (global "security" settings). */
    public const DEFAULTS = ['code_validity_minutes' => 10, 'code_max_attempts' => 5, 'code_sends_per_hour' => 5];

    protected $fillable = ['user_id', 'code_hash', 'attempts', 'expires_at'];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'expires_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    public function matches(string $code): bool
    {
        return hash_equals($this->code_hash, self::hash($code));
    }

    /** One of the security settings, with its default; never below 1. */
    public static function setting(string $key): int
    {
        $value = AppSetting::query()->whereNull('entity_id')->where('key', 'security')->value('value');

        return max(1, (int) (((array) $value)[$key] ?? self::DEFAULTS[$key]));
    }
}
