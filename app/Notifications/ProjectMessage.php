<?php

namespace App\Notifications;

use App\Notifications\Channels\PushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** One email shape for every project event (created, stage to validate, decision, message, delivery, reminder). */
class ProjectMessage extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array<int, string>  $lines */
    public function __construct(
        public readonly string $event,
        public readonly string $subject,
        public readonly array $lines,
        public readonly string $actionLabel,
        public readonly string $actionUrl,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        // Clients who chose the "Mes projets" topic also get it on their devices (CDC 13); the team keeps email.
        return PushChannel::wants($notifiable) ? ['mail', PushChannel::class] : ['mail'];
    }

    /** @return array{title: string, body: string, url: string, tag: string} */
    public function toPush(object $notifiable): array
    {
        return ['title' => $this->subject, 'body' => $this->lines[0] ?? '', 'url' => $this->actionUrl, 'tag' => 'project-'.$this->event];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject);
        foreach ($this->lines as $line) {
            $mail->line($line);
        }

        return $mail->action($this->actionLabel, $this->actionUrl);
    }
}
