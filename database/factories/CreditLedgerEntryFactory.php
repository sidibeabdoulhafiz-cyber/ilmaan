<?php

namespace Database\Factories;

use App\Enums\CreditReason;
use App\Models\CreditLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CreditLedgerEntry> Prefer App\Actions\Credit\RecordCredit, which keeps the running balance. */
class CreditLedgerEntryFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'amount' => 1000, 'balance_after' => 1000, 'reason' => CreditReason::Adjustment];
    }
}
