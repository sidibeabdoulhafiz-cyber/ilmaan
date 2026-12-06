<?php

namespace App\Actions\Referrals;

use App\Actions\Credit\RecordCredit;
use App\Enums\CreditReason;
use App\Enums\ReferralStatus;
use App\Enums\RewardGrantStatus;
use App\Models\RewardGrant;
use App\Notifications\RewardAcquired;
use Illuminate\Support\Facades\DB;

/**
 * Turns a pending reward into credit once the safety delay is over and nothing holds it (CDC 11.2).
 * A reward whose qualifying payment no longer stands is cancelled instead.
 */
class AcquireReward
{
    public function __construct(private readonly RecordCredit $record) {}

    public function __invoke(RewardGrant $grant): bool
    {
        $acquired = DB::transaction(function () use ($grant): bool {
            /** @var RewardGrant $locked */
            $locked = RewardGrant::query()->lockForUpdate()->findOrFail($grant->id);
            if (! $locked->isPending() || $locked->needs_review || $locked->available_at->isFuture()) {
                return false;
            }

            $locked->load('referral.qualifyingInvoice', 'rule', 'beneficiary');
            if ($locked->referral === null || $locked->rule === null) {
                return false; // loyalty credit is acquired when it is created
            }
            if ($locked->referral->qualifyingInvoice?->isPaid() !== true) {
                $locked->forceFill(['status' => RewardGrantStatus::Cancelled, 'review_reason' => 'Le paiement du filleul n’est plus valable.'])->save();

                return false;
            }

            $validity = $locked->rule->validity_days;
            $locked->forceFill([
                'status' => RewardGrantStatus::Acquired,
                'remaining' => $locked->amount,
                'acquired_at' => now(),
                'expires_at' => $validity !== null ? now()->addDays($validity) : null,
            ])->save();
            ($this->record)($locked->beneficiary, $locked->amount, CreditReason::ReferralReward, grant: $locked);
            $locked->referral->forceFill(['status' => ReferralStatus::Rewarded])->save();

            return true;
        });

        if ($acquired) {
            $grant->refresh();
            $grant->beneficiary->notify(new RewardAcquired($grant));
        }

        return $acquired;
    }
}
