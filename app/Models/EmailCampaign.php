<?php

namespace App\Models;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use Database\Factories\EmailCampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * CDC 13.1: a message sent to a segment now, at a date, or every N days.
 *
 * @property int $id
 * @property string $name
 * @property string $subject
 * @property string $body
 * @property string|null $button_label
 * @property string|null $button_url
 * @property CampaignAudience $audience
 * @property array<int, int>|null $entity_ids
 * @property array<int, int>|null $user_ids
 * @property CampaignStatus $status
 * @property Carbon|null $scheduled_at
 * @property int|null $repeat_every_days
 * @property int|null $max_runs
 * @property bool $stop_when_acted
 * @property int $run
 * @property int|null $created_by
 * @property Carbon $created_at
 */
class EmailCampaign extends Model
{
    /** @use HasFactory<EmailCampaignFactory> */
    use HasFactory;

    protected $fillable = ['name', 'subject', 'body', 'button_label', 'button_url', 'audience', 'entity_ids', 'user_ids', 'status', 'scheduled_at', 'repeat_every_days', 'max_runs', 'stop_when_acted', 'run', 'created_by'];

    /** @var array<string, mixed> */
    protected $attributes = ['audience' => 'all', 'status' => 'draft', 'stop_when_acted' => true, 'run' => 0];

    protected function casts(): array
    {
        return [
            'audience' => CampaignAudience::class,
            'status' => CampaignStatus::class,
            'entity_ids' => 'array',
            'user_ids' => 'array',
            'scheduled_at' => 'datetime',
            'repeat_every_days' => 'integer',
            'max_runs' => 'integer',
            'stop_when_acted' => 'boolean',
            'run' => 'integer',
        ];
    }

    /** @return HasMany<EmailRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(EmailRecipient::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [CampaignStatus::Draft, CampaignStatus::Scheduled], true) && $this->run === 0;
    }

    /** Subject or body with the contact's variables: {{prenom}}, {{nom}}. */
    public function personalize(string $text, User $user): string
    {
        return strtr($text, [
            '{{prenom}}' => Str::before(trim($user->name), ' '),
            '{{nom}}' => trim($user->name),
        ]);
    }
}
