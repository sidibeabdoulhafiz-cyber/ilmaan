<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 9.4: the deposit is paid, the dates are held for the client. */
class BookingConfirmed extends Notification implements ShouldQueue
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
            ->subject(__('emails.booking_confirmed_subject', ['space' => $space->name]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.booking_confirmed_line', ['space' => $space->name, 'when' => $this->booking->when()]))
            ->action(__('emails.booking_confirmed_action'), route('client.bookings'));
    }
}
