<?php

namespace App\Listeners;

use App\Actions\Credit\RecordCredit;
use App\Enums\CreditReason;
use App\Enums\RewardGrantStatus;
use App\Events\InvoicePaid;
use App\Models\RewardGrant;
use App\Support\LoyaltySettings;
use Illuminate\Support\Facades\DB;

/** CDC 11.4: a share of each online payment comes back as credit (never on the part already paid with credit). */
class AwardLoyaltyCredit
{
    public function __construct(private readonly RecordCredit $record) {}

    public function handle(InvoicePaid $event): void
    {
        $percent = LoyaltySettings::cashbackPercent();
        $invoice = $event->invoice;
        $amount = $percent === null ? 0 : intdiv($invoice->amountDue() * $percent, 100);
        if ($amount <= 0 || RewardGrant::query()->where('invoice_id', $invoice->id)->exists()) {
            return;
        }

        DB::transaction(function () use ($invoice, $amount): void {
            $validity = LoyaltySettings::cashbackValidityDays();
            $grant = RewardGrant::query()->create([
                'invoice_id' => $invoice->id,
                'user_id' => $invoice->user_id,
                'amount' => $amount,
                'remaining' => $amount,
                'status' => RewardGrantStatus::Acquired,
                'available_at' => now(),
                'acquired_at' => now(),
                'expires_at' => $validity !== null ? now()->addDays($validity) : null,
            ]);
            $invoice->loadMissing('client');
            ($this->record)($invoice->client, $amount, CreditReason::Loyalty, grant: $grant, invoice: $invoice);
        });
    }
}
