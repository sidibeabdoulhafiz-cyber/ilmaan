<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CDC 13.2: one browser that accepted web push, with the topics its owner chose.
 *
 * @property int $id
 * @property int $user_id
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property string $public_key
 * @property string $auth_token
 * @property string $content_encoding
 * @property array<int, string> $topics
 * @property string|null $user_agent
 * @property Carbon|null $last_sent_at
 * @property-read User $user
 */
class PushSubscription extends Model
{
    /** CDC 13: the topics offered, in this order. */
    public const TOPICS = ['creative', 'academy', 'sawa', 'offers', 'projects'];

    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'content_encoding', 'topics', 'user_agent', 'last_sent_at'];

    protected $hidden = ['endpoint', 'public_key', 'auth_token'];

    protected function casts(): array
    {
        return [
            'topics' => 'array',
            'last_sent_at' => 'datetime',
        ];
    }

    /** @return array<string, string> */
    public static function topicOptions(): array
    {
        return collect(self::TOPICS)->mapWithKeys(fn (string $topic): array => [$topic => __('client.push_topics.'.$topic)])->all();
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    /**
     * @param  Builder<PushSubscription>  $query
     * @return Builder<PushSubscription>
     */
    public function scopeForTopic(Builder $query, string $topic): Builder
    {
        return $query->whereJsonContains('topics', $topic);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
