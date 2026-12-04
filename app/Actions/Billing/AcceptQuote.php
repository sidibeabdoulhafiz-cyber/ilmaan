<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\QuoteStatus;
use App\Models\Invoice;
use App\Models\Quote;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Client accepts a quote: a deposit invoice (or a full one at 100 %) is issued once. */
class AcceptQuote
{
    public function __invoke(Quote $quote): Invoice
    {
        return DB::transaction(function () use ($quote): Invoice {
            /** @var Quote $locked */
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($locked->status === QuoteStatus::Accepted) {
                /** @var Invoice */
                return $locked->invoices()->oldest('id')->firstOrFail();
            }
            if ($locked->status !== QuoteStatus::Sent || $locked->isExpired()) {
                throw ValidationException::withMessages(['quote' => 'Ce devis ne peut plus être accepté.']);
            }

            $locked->recalculate();
            $percent = max(1, min(100, $locked->deposit_percent));
            $amount = (int) round($locked->total * $percent / 100);

            $locked->forceFill(['status' => QuoteStatus::Accepted, 'accepted_at' => now()])->save();

            return Invoice::query()->create([
                'number' => DocumentNumber::next('invoices', 'FAC'),
                'entity_id' => $locked->entity_id,
                'user_id' => $locked->user_id,
                'quote_id' => $locked->id,
                'kind' => $percent === 100 ? InvoiceKind::Full : InvoiceKind::Deposit,
                'amount' => $amount,
                'status' => InvoiceStatus::Unpaid,
                'due_at' => now()->addDays(7),
            ]);
        });
    }
}
