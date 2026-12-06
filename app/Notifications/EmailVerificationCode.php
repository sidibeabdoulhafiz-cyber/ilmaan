<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The 6-digit code that confirms the email of a new account (CDC 13). */
class EmailVerificationCode extends Notification
{
    public function __construct(public readonly string $code, public readonly int $minutes) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.code_subject', ['code' => $this->code]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.code_line'))
            ->line('**'.$this->code.'**')
            ->line(__('emails.code_validity', ['minutes' => $this->minutes]))
            ->line(__('emails.code_ignore'));
    }
}
