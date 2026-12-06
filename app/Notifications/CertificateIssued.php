<?php

namespace App\Notifications;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The certificate is ready in the participant space. */
class CertificateIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Certificate $certificate) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.certificate_subject', ['course' => $this->certificate->enrollment->session->course->title]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.certificate_line', ['number' => $this->certificate->number]))
            ->action(__('emails.certificate_action'), route('client.academy'))
            ->salutation(__('emails.payment_salutation'));
    }
}
