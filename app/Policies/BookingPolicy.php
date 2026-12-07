<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/** CDC 9.4: the client sees their own bookings; the team those of its entities. */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bookings.view');
    }

    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || ($user->can('bookings.view') && $user->canAccessEntity($booking->entity_id));
    }

    public function create(User $user): bool
    {
        return false; // requests come from the client space
    }

    public function update(User $user, Booking $booking): bool
    {
        return $user->can('bookings.update') && $user->canAccessEntity($booking->entity_id);
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false; // bookings are cancelled, never deleted (quotes and invoices point to them)
    }

    /** The client may withdraw a request until it is confirmed. */
    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id && $booking->status->isOpen();
    }
}
