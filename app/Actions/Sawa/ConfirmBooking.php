<?php

namespace App\Actions\Sawa;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingConfirmed;

/** CDC 9.4 and 12: the paid deposit (verified payment only) confirms the booking and takes the dates in the calendar. */
class ConfirmBooking
{
    public function __invoke(Booking $booking): void
    {
        if ($booking->status === BookingStatus::Confirmed || $booking->status === BookingStatus::Cancelled) {
            return;
        }
        $booking->forceFill(['status' => BookingStatus::Confirmed, 'confirmed_at' => now()])->save();
        $booking->client->notify(new BookingConfirmed($booking));
    }
}
