<?php

namespace App\Policies;

use App\Models\CreditLedgerEntry;
use App\Models\User;

/** The ledger is append-only (CDC 11.2): lines are read, never changed or deleted. */
class CreditLedgerEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, CreditLedgerEntry $entry): bool
    {
        return $entry->user_id === $user->id || $user->can('referrals.view');
    }

    public function create(User $user): bool
    {
        return $user->can('referrals.update');
    }

    public function update(User $user, CreditLedgerEntry $entry): bool
    {
        return false;
    }

    public function delete(User $user, CreditLedgerEntry $entry): bool
    {
        return false;
    }
}
