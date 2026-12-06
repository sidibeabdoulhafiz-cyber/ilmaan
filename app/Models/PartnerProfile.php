<?php

namespace App\Models;

use App\Enums\PartnerKind;
use App\Enums\PartnerStatus;
use App\Enums\ReferralStatus;
use Database\Factories\PartnerProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CDC 11.3: an account that brings clients (agency, influencer, school…). Requested, then approved by the administrator.
 *
 * @property int $id
 * @property int $user_id
 * @property string $organization
 * @property PartnerKind $kind
 * @property string|null $website
 * @property string|null $message
 * @property PartnerStatus $status
 * @property int|null $form_submission_id
 * @property Carbon|null $approved_at
 * @property int|null $approved_by
 */
class PartnerProfile extends Model
{
    /** @use HasFactory<PartnerProfileFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'organization', 'kind', 'website', 'message', 'status', 'form_submission_id', 'approved_at', 'approved_by'];

    protected function casts(): array
    {
        return ['kind' => PartnerKind::class, 'status' => PartnerStatus::class, 'approved_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isActive(): bool
    {
        return $this->status === PartnerStatus::Active;
    }

    /** Referees who completed their first payment (CDC 11.3: "parrainages validés"). */
    public function validatedReferrals(): int
    {
        return Referral::query()->where('referrer_id', $this->user_id)
            ->whereIn('status', [ReferralStatus::Qualified->value, ReferralStatus::Rewarded->value])->count();
    }

    public function tier(): ?PartnerTier
    {
        return PartnerTier::reachedWith($this->validatedReferrals());
    }

    /** The account's partner profile when it is active. */
    public static function activeFor(?int $userId): ?self
    {
        return $userId === null ? null
            : self::query()->where('user_id', $userId)->where('status', PartnerStatus::Active->value)->first();
    }
}
