<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 9.3: the satisfaction form, sent automatically at the end of the session. */
class EvaluationRequested extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject(__('emails.evaluation_subject', ['course' => $this->enrollment->session->course->title]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.evaluation_line'))
            ->action(__('emails.evaluation_action'), route('client.academy'))
            ->salutation(__('emails.payment_salutation'));
    }
}
