<?php

namespace App\Models;

use App\Enums\RewardGrantStatus;
use Database\Factories\RewardGrantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A reward earned by one referral (CDC 11.2), or loyalty credit after a payment (CDC 11.4, no rule nor referral): pending during the safety delay (or until the team reviews it),
 * then acquired as credit, used as it is spent, or expired.
 *
 * @property int $id
 * @property int|null $reward_rule_id
 * @property int|null $referral_id
 * @property int|null $invoice_id
 * @property int $user_id
 * @property int $amount
 * @property int $remaining
 * @property RewardGrantStatus $status
 * @property bool $needs_review
 * @property string|null $review_reason
 * @property Carbon $available_at
 * @property Carbon|null $acquired_at
 * @property Carbon|null $expires_at
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 */
class RewardGrant extends Model
{
    /** @use HasFactory<RewardGrantFactory> */
    use HasFactory;

    protected $fillable = ['reward_rule_id', 'referral_id', 'invoice_id', 'user_id', 'amount', 'remaining', 'status', 'needs_review', 'review_reason', 'available_at', 'acquired_at', 'expires_at', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return [
            'status' => RewardGrantStatus::class,
            'amount' => 'integer',
            'remaining' => 'integer',
            'needs_review' => 'boolean',
            'available_at' => 'datetime',
            'acquired_at' => 'datetime',
            'expires_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RewardRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(RewardRule::class, 'reward_rule_id');
    }

    /** @return BelongsTo<Referral, $this> */
    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    /** @return BelongsTo<User, $this> */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === RewardGrantStatus::Pending;
    }
}
