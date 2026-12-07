<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 15: a client asked for their personal data to be deleted; an administrator handles it (D060). */
class DataDeletionRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly User $client) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.deletion_subject'))
            ->line(__('emails.deletion_line', ['name' => $this->client->name, 'email' => $this->client->email]))
            ->line(__('emails.deletion_hint'))
            ->action(__('emails.deletion_action'), url('/admin/users/'.$this->client->id.'/edit'));
    }
}
