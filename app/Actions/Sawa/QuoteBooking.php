<?php

namespace App\Actions\Sawa;

use App\Enums\BookingStatus;
use App\Enums\QuoteStatus;
use App\Models\Booking;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CDC 9.4 "devis événementiel": opens a draft quote from the request (space × units at its price, deposit of the space).
 * The team completes it (services, catering…) and sends it from the quotes screen.
 */
class QuoteBooking
{
    public function __invoke(Booking $booking): Quote
    {
        if ($booking->quote !== null) {
            return $booking->quote;
        }
        if (! $booking->status->isOpen()) {
            throw ValidationException::withMessages(['booking' => 'Cette demande est close.']);
        }

        return DB::transaction(function () use ($booking): Quote {
            $space = $booking->space;
            $quote = Quote::query()->create([
                'number' => DocumentNumber::next('quotes', 'DEV'),
                'entity_id' => $booking->entity_id,
                'user_id' => $booking->user_id,
                'status' => QuoteStatus::Draft,
                'deposit_percent' => $space->deposit_percent,
                'notes' => 'Réservation '.$booking->number.' : '.$space->name.', '.$booking->when().'.',
            ]);
            if ($space->price !== null) {
                QuoteLine::query()->create([
                    'quote_id' => $quote->id,
                    'label' => $space->name.' ('.$space->price_unit->label().')',
                    'quantity' => $booking->units(),
                    'unit_price' => $space->price,
                ]);
            }
            $quote->recalculate();
            $booking->forceFill(['quote_id' => $quote->id, 'status' => BookingStatus::Quoted])->save();

            return $quote;
        });
    }
}
