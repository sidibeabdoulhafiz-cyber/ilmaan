<?php

namespace App\Notifications;

use App\Models\PartnerProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The partner space is open (CDC 11.3). */
class PartnerApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly PartnerProfile $profile) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.partner_subject'))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.partner_line', ['organization' => $this->profile->organization]))
            ->action(__('emails.partner_action'), route('client.partner'))
            ->salutation(__('emails.payment_salutation'));
    }
}
