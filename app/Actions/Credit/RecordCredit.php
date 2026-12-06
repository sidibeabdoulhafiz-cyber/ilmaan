<?php

namespace App\Actions\Credit;

use App\Enums\CreditReason;
use App\Models\CreditLedgerEntry;
use App\Models\Invoice;
use App\Models\RewardGrant;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * The only way to move ILMAAN credit (CDC 11.2): appends a ledger line with the running balance,
 * under a lock on the account so two movements never read the same balance. The balance never goes below zero.
 */
class RecordCredit
{
    public function __invoke(
        User $user,
        int $amount,
        CreditReason $reason,
        ?RewardGrant $grant = null,
        ?Invoice $invoice = null,
        ?string $note = null,
        ?User $by = null,
    ): CreditLedgerEntry {
        if ($amount === 0) {
            throw new DomainException('A credit movement cannot be zero.');
        }

        return DB::transaction(function () use ($user, $amount, $reason, $grant, $invoice, $note, $by): CreditLedgerEntry {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $balance = CreditLedgerEntry::balanceOf($user) + $amount;
            if ($balance < 0) {
                throw new DomainException('Not enough credit.');
            }

            return CreditLedgerEntry::query()->create([
                'user_id' => $user->id,
                'amount' => $amount,
                'balance_after' => $balance,
                'reason' => $reason,
                'reward_grant_id' => $grant?->id,
                'invoice_id' => $invoice?->id,
                'note' => $note,
                'created_by' => $by?->id,
            ]);
        });
    }
}
