<?php

namespace App\Notifications;

use App\Models\Form;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Automatic reply written in the admin (CDC 8.1). */
class FormAutoReply extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Form $form) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->form->autoreply_subject ?: $this->form->name);
        foreach (preg_split('/\R{2,}/', (string) $this->form->autoreply_body) ?: [] as $paragraph) {
            $mail->line($paragraph);
        }

        return $mail;
    }
}
