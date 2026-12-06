<?php

namespace App\Actions\Referrals;

use App\Enums\InvoiceStatus;
use App\Enums\ReferralStatus;
use App\Enums\RewardBeneficiary;
use App\Enums\RewardGrantStatus;
use App\Models\Invoice;
use App\Models\PartnerProfile;
use App\Models\Referral;
use App\Models\RewardGrant;
use App\Models\RewardRule;
use App\Support\ReferralSettings;
use Illuminate\Support\Facades\DB;

/**
 * CDC 11.2: the referee's first complete payment qualifies the referral. Each matching rule creates a
 * pending reward, acquired after the safety delay; fraud signals and amounts above the threshold wait for the team.
 */
class QualifyReferral
{
    /** @return array<int, RewardGrant> */
    public function __invoke(Invoice $invoice): array
    {
        if (! ReferralSettings::enabled() || ! $invoice->isPaid()) {
            return [];
        }

        return DB::transaction(function () use ($invoice): array {
            $referral = Referral::query()->where('referee_id', $invoice->user_id)
                ->where('status', ReferralStatus::Registered->value)->lockForUpdate()->first();
            $paidBefore = Invoice::query()->where('user_id', $invoice->user_id)
                ->where('status', InvoiceStatus::Paid->value)->whereKeyNot($invoice->id)->exists();
            if ($referral === null || $paidBefore) {
                return [];
            }

            $referral->forceFill(['status' => ReferralStatus::Qualified, 'qualifying_invoice_id' => $invoice->id, 'qualified_at' => now()])->save();
            $paidReferrals = Referral::query()->where('referrer_id', $referral->referrer_id)
                ->whereIn('status', [ReferralStatus::Qualified->value, ReferralStatus::Rewarded->value])->count();

            $partner = PartnerProfile::activeFor($referral->referrer_id);
            $grants = [];
            foreach (RewardRule::query()->where('is_active', true)->orderBy('id')->get() as $rule) {
                $amount = $rule->rewardFor($invoice);
                if (! $rule->appliesTo($invoice, $paidReferrals, $partner) || $amount <= 0) {
                    continue;
                }

                $beneficiaryId = $rule->beneficiary === RewardBeneficiary::Referrer ? $referral->referrer_id : $referral->referee_id;
                $reason = $this->reviewReason($referral, $beneficiaryId, $amount);
                $grants[] = RewardGrant::query()->create([
                    'reward_rule_id' => $rule->id,
                    'referral_id' => $referral->id,
                    'user_id' => $beneficiaryId,
                    'amount' => $amount,
                    'status' => RewardGrantStatus::Pending,
                    'needs_review' => $reason !== null,
                    'review_reason' => $reason,
                    'available_at' => now()->addDays(ReferralSettings::safetyDays()),
                ]);
            }

            return $grants;
        });
    }

    /** CDC 11.2 anti-fraud: shared address with another referee, daily cap, manual review above a threshold. */
    private function reviewReason(Referral $referral, int $beneficiaryId, int $amount): ?string
    {
        $threshold = ReferralSettings::reviewAbove();
        if ($threshold !== null && $amount > $threshold) {
            return 'Montant au-dessus du seuil de validation.';
        }

        $cap = ReferralSettings::dailyCap();
        if ($cap !== null && RewardGrant::query()->where('user_id', $beneficiaryId)->where('created_at', '>=', today())->count() >= $cap) {
            return 'Plafond quotidien atteint.';
        }

        if ($referral->signup_ip !== null && Referral::query()->where('referrer_id', $referral->referrer_id)
            ->whereKeyNot($referral->id)->where('signup_ip', $referral->signup_ip)->exists()) {
            return 'Même adresse de connexion qu’un autre filleul.';
        }

        return null;
    }
}
