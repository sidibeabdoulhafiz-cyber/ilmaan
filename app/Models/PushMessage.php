<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Database\Factories\PushMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CDC 13.2: a notification written in the admin, sent to one topic now or at a date.
 *
 * @property int $id
 * @property string $title
 * @property string $body
 * @property string|null $url
 * @property string $topic
 * @property int|null $entity_id
 * @property CampaignStatus $status
 * @property Carbon|null $scheduled_at
 * @property int $sent_count
 * @property int $failed_count
 * @property int $expired_count
 * @property int|null $created_by
 * @property-read Entity|null $entity
 */
class PushMessage extends Model
{
    /** @use HasFactory<PushMessageFactory> */
    use HasFactory;

    protected $fillable = ['title', 'body', 'url', 'topic', 'entity_id', 'status', 'scheduled_at', 'sent_count', 'failed_count', 'expired_count', 'created_by'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'sent_count' => 0, 'failed_count' => 0, 'expired_count' => 0];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'scheduled_at' => 'datetime',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'expired_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [CampaignStatus::Draft, CampaignStatus::Scheduled], true);
    }

    /** @return array{title: string, body: string, url: string, tag: string} */
    public function payload(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url ?: url('/'), 'tag' => 'message-'.$this->id];
    }
}
