<?php

namespace App\Notifications;

use App\Models\Brief;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BriefSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Brief $brief) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.brief_subject', ['template' => $this->brief->template->name]))
            ->line(__('emails.brief_line', ['client' => $this->brief->client->name, 'template' => $this->brief->template->name]))
            ->action(__('emails.brief_action'), url('/admin/briefs/'.$this->brief->id));
    }
}
