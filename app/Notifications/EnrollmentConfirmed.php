<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The seat is confirmed: date, time zone and where to find the link and materials. */
class EnrollmentConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Enrollment $enrollment) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->enrollment->session;

        return (new MailMessage)
            ->subject(__('emails.enrollment_subject', ['course' => $session->course->title]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.enrollment_line', ['course' => $session->course->title, 'when' => $session->when()]))
            ->line(__('emails.enrollment_where'))
            ->action(__('emails.enrollment_action'), route('client.academy'))
            ->salutation(__('emails.payment_salutation'));
    }
}
