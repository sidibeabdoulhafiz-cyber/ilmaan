<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 3.1 (Réservation Sawa → gestionnaire): a new booking request to answer. */
class BookingRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $space = $this->booking->space;

        return (new MailMessage)
            ->subject(__('emails.booking_request_subject', ['number' => $this->booking->number, 'space' => $space->name]))
            ->line(__('emails.booking_request_line', ['client' => $this->booking->client->name, 'space' => $space->name, 'when' => $this->booking->when()]))
            ->action(__('emails.booking_request_action'), url('/admin/bookings'));
    }
}
