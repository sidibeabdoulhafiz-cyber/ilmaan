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
            ->subject('Nouveau brief : '.$this->brief->template->name)
            ->line($this->brief->client->name.' a envoyé un brief « '.$this->brief->template->name.' ».')
            ->action('Ouvrir le brief', url('/admin/briefs/'.$this->brief->id));
    }
}
