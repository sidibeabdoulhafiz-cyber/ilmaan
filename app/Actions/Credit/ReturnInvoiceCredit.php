<?php

namespace App\Actions\Credit;

use App\Enums\CreditReason;
use App\Models\CreditLedgerEntry;
use App\Models\Invoice;

/** The credit used on a cancelled invoice goes back to the wallet, once, as a new ledger line (no expiry). */
class ReturnInvoiceCredit
{
    public function __construct(private readonly RecordCredit $record) {}

    public function __invoke(Invoice $invoice): void
    {
        $alreadyReturned = CreditLedgerEntry::query()->where('invoice_id', $invoice->id)
            ->where('reason', CreditReason::InvoiceCancelled->value)->exists();
        if ($alreadyReturned || $invoice->credit_used <= 0) {
            return;
        }

        $invoice->loadMissing('client');
        ($this->record)($invoice->client, $invoice->credit_used, CreditReason::InvoiceCancelled, invoice: $invoice);
    }
}
