<?php

namespace App\Actions\Referrals;

use App\Actions\Credit\RecordCredit;
use App\Enums\CreditReason;
use App\Enums\RewardGrantStatus;
use App\Models\CreditLedgerEntry;
use App\Models\RewardGrant;
use Illuminate\Support\Facades\DB;

/** At its end of validity, the unspent part of a reward leaves the wallet (CDC 11.2: "expirée"). */
class ExpireReward
{
    public function __construct(private readonly RecordCredit $record) {}

    public function __invoke(RewardGrant $grant): bool
    {
        return DB::transaction(function () use ($grant): bool {
            /** @var RewardGrant $locked */
            $locked = RewardGrant::query()->lockForUpdate()->with('beneficiary')->findOrFail($grant->id);
            if ($locked->status !== RewardGrantStatus::Acquired || $locked->expires_at === null || $locked->expires_at->isFuture()) {
                return false;
            }

            $amount = min($locked->remaining, CreditLedgerEntry::balanceOf($locked->beneficiary));
            if ($amount > 0) {
                ($this->record)($locked->beneficiary, -$amount, CreditReason::Expiry, grant: $locked);
            }
            $locked->forceFill(['status' => RewardGrantStatus::Expired, 'remaining' => 0])->save();

            return true;
        });
    }
}
