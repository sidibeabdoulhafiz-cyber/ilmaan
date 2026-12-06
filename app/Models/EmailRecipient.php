<?php

namespace App\Models;

use App\Enums\RecipientStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CDC 13.1 send log: one contact, one run of a campaign.
 *
 * @property int $id
 * @property int $email_campaign_id
 * @property int $user_id
 * @property int $run
 * @property string $token
 * @property RecipientStatus $status
 * @property string|null $skip_reason
 * @property Carbon|null $sent_at
 * @property Carbon|null $opened_at
 * @property Carbon|null $clicked_at
 * @property Carbon|null $unsubscribed_at
 */
class EmailRecipient extends Model
{
    protected $fillable = ['email_campaign_id', 'user_id', 'run', 'token', 'status', 'skip_reason', 'sent_at', 'opened_at', 'clicked_at', 'unsubscribed_at'];

    protected function casts(): array
    {
        return [
            'status' => RecipientStatus::class,
            'run' => 'integer',
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<EmailCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
