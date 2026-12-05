<?php

namespace App\Actions\Billing;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use App\Notifications\QuoteSent;
use App\Support\EntitySettings;
use Illuminate\Validation\ValidationException;

class SendQuote
{
    public function __invoke(Quote $quote): Quote
    {
        $quote->recalculate();

        if ($quote->total <= 0) {
            throw ValidationException::withMessages(['lines' => 'Le devis doit contenir au moins une ligne chiffrée.']);
        }

        $days = (int) (new EntitySettings($quote->entity))->get('billing.quote_validity_days', 14);

        $quote->forceFill([
            'status' => QuoteStatus::Sent,
            'sent_at' => now(),
            'valid_until' => $quote->valid_until ?? now()->addDays(max(1, $days)),
        ])->save();
        $quote->client->notify(new QuoteSent($quote));

        return $quote;
    }
}
