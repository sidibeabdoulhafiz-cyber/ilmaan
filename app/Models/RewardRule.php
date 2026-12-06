<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\RewardBeneficiary;
use App\Enums\RewardKind;
use App\Support\Money;
use App\Support\PartnerAudience;
use Database\Factories\RewardRuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CDC 11.2: what a paying referral earns, for the referrer or the referee. All values are set by ILMAAN in the admin.
 *
 * @property int $id
 * @property int|null $entity_id
 * @property string $name
 * @property RewardBeneficiary $beneficiary
 * @property RewardKind $kind
 * @property int|null $amount
 * @property int|null $percent
 * @property int|null $max_amount
 * @property int|null $min_invoice_amount
 * @property int|null $nth_referral
 * @property int|null $validity_days
 * @property bool $is_active
 * @property Audience $audience
 * @property int|null $partner_tier_id
 */
class RewardRule extends Model
{
    /** @use HasFactory<RewardRuleFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['audience' => 'all'];

    protected $fillable = ['entity_id', 'name', 'beneficiary', 'kind', 'amount', 'percent', 'max_amount', 'min_invoice_amount', 'nth_referral', 'validity_days', 'is_active', 'audience', 'partner_tier_id'];

    protected function casts(): array
    {
        return [
            'beneficiary' => RewardBeneficiary::class,
            'kind' => RewardKind::class,
            'amount' => 'integer',
            'percent' => 'integer',
            'max_amount' => 'integer',
            'min_invoice_amount' => 'integer',
            'nth_referral' => 'integer',
            'validity_days' => 'integer',
            'is_active' => 'boolean',
            'audience' => Audience::class,
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<PartnerTier, $this> */
    public function partnerTier(): BelongsTo
    {
        return $this->belongsTo(PartnerTier::class);
    }

    /** @return HasMany<RewardGrant, $this> */
    public function grants(): HasMany
    {
        return $this->hasMany(RewardGrant::class);
    }

    /**
     * Does this rule reward a referral that qualified with this invoice?
     *
     * @param  int  $paidReferrals  the referrer's paying referrals, this one included
     * @param  PartnerProfile|null  $partner  the referrer's active partner profile (CDC 11.3)
     */
    public function appliesTo(Invoice $invoice, int $paidReferrals, ?PartnerProfile $partner = null): bool
    {
        return $this->is_active
            && PartnerAudience::matches($this->audience, $this->partner_tier_id, $partner, $paidReferrals)
            && ($this->entity_id === null || $this->entity_id === $invoice->entity_id)
            && ($this->min_invoice_amount === null || $invoice->amount >= $this->min_invoice_amount)
            && ($this->nth_referral === null || $this->beneficiary !== RewardBeneficiary::Referrer || $paidReferrals === $this->nth_referral);
    }

    /** FCFA earned for this invoice; a commission is rounded down and capped. */
    public function rewardFor(Invoice $invoice): int
    {
        $amount = $this->kind === RewardKind::Commission
            ? intdiv($invoice->amount * (int) $this->percent, 100)
            : (int) $this->amount;

        return $this->max_amount !== null ? min($amount, $this->max_amount) : $amount;
    }

    public function summary(): string
    {
        return $this->kind === RewardKind::Commission
            ? $this->percent.' % du paiement'.($this->max_amount !== null ? ' (max '.Money::fcfa($this->max_amount).')' : '')
            : Money::fcfa((int) $this->amount);
    }
}
