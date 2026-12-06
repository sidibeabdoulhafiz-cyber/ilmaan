<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * CDC 13: the consent log, one line per change, per channel (append-only).
 *
 * @property int $id
 * @property int $user_id
 * @property string $channel
 * @property bool $granted
 * @property string $source
 * @property string|null $ip
 * @property Carbon $created_at
 */
class Consent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'channel', 'granted', 'source', 'ip'];

    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The consent log is append-only.'));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
