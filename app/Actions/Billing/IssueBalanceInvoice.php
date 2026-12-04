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

/** Balance invoice = quote total minus every invoice already issued for it. */
class IssueBalanceInvoice
{
    public function __invoke(Quote $quote): Invoice
    {
        return DB::transaction(function () use ($quote): Invoice {
            /** @var Quote $locked */
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);
            $billed = (int) $locked->invoices()->where('status', '!=', InvoiceStatus::Cancelled->value)->sum('amount');
            $remaining = $locked->total - $billed;

            if ($locked->status !== QuoteStatus::Accepted || $remaining <= 0) {
                throw ValidationException::withMessages(['quote' => 'Aucun solde à facturer pour ce devis.']);
            }

            return Invoice::query()->create([
                'number' => DocumentNumber::next('invoices', 'FAC'),
                'entity_id' => $locked->entity_id,
                'user_id' => $locked->user_id,
                'quote_id' => $locked->id,
                'kind' => InvoiceKind::Balance,
                'amount' => $remaining,
                'status' => InvoiceStatus::Unpaid,
                'due_at' => now()->addDays(7),
            ]);
        });
    }
}
