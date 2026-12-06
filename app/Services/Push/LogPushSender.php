<?php

namespace App\Services\Push;

use App\Contracts\PushSender;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/** Used while no VAPID keys are set (local, tests): notifications are written to the log instead of sent. */
class LogPushSender implements PushSender
{
    public function send(Collection $subscriptions, array $payload): array
    {
        Log::info('Push notification (not sent: no keys)', ['title' => $payload['title'], 'subscriptions' => $subscriptions->count()]);

        return ['sent' => $subscriptions->count(), 'failed' => 0, 'expired' => []];
    }

    public function publicKey(): ?string
    {
        return null;
    }
}
