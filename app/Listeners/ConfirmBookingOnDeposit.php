<?php

namespace App\Listeners;

use App\Actions\Sawa\ConfirmBooking;
use App\Events\InvoicePaid;
use App\Models\Booking;

/** The first paid invoice of a booking quote (the deposit) confirms the booking. */
class ConfirmBookingOnDeposit
{
    public function __construct(private readonly ConfirmBooking $confirm) {}

    public function handle(InvoicePaid $event): void
    {
        $quoteId = $event->invoice->quote_id;
        $booking = $quoteId !== null ? Booking::query()->where('quote_id', $quoteId)->first() : null;
        if ($booking !== null) {
            ($this->confirm)($booking);
        }
    }
}
