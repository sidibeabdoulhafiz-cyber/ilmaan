<?php

namespace App\Notifications\Channels;

use App\Contracts\PushSender;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** CDC 13: personal notifications (topic "Mes projets") to the browsers of the user who chose that topic. */
class PushChannel
{
    public function __construct(private readonly PushSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toPush')) {
            return;
        }

        $subscriptions = PushSubscription::query()->where('user_id', $notifiable->id)->forTopic('projects')->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $report = $this->sender->send($subscriptions, $notification->toPush($notifiable));
        PushSubscription::query()->whereKey($report['expired'])->delete();
    }

    public static function wants(object $notifiable): bool
    {
        return $notifiable instanceof User && PushSubscription::query()->where('user_id', $notifiable->id)->forTopic('projects')->exists();
    }
}
