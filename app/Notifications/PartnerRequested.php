<?php

namespace App\Notifications;

use App\Models\PartnerProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 8.1: a partnership request is for the administrator. */
class PartnerRequested extends Notification implements ShouldQueue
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
            ->subject(__('emails.partner_request_subject', ['organization' => $this->profile->organization]))
            ->line(__('emails.partner_request_line', ['organization' => $this->profile->organization, 'kind' => $this->profile->kind->label()]))
            ->action(__('emails.partner_request_action'), url('/admin/partner-profiles'));
    }
}
