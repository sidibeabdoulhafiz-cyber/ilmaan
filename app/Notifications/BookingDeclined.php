<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 9.4: the team cannot take the request (dates, size of the event…). */
class BookingDeclined extends Notification implements ShouldQueue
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
        $mail = (new MailMessage)
            ->subject(__('emails.booking_declined_subject', ['space' => $space->name]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.booking_declined_line', ['space' => $space->name, 'when' => $this->booking->when()]));
        if (filled($this->booking->decline_reason)) {
            $mail->line(__('emails.booking_declined_reason', ['reason' => $this->booking->decline_reason]));
        }

        return $mail->action(__('emails.booking_declined_action'), route('client.bookings'));
    }
}
