<?php

namespace App\Contracts;

use App\Models\PushSubscription;
use Illuminate\Support\Collection;

/** CDC 6, 13.2: web push goes through an adapter, so the sending library can change by configuration. */
interface PushSender
{
    /**
     * Sends one payload to each subscription.
     *
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @param  array{title: string, body: string, url: string, tag?: string}  $payload
     * @return array{sent: int, failed: int, expired: array<int, int>} expired: ids of the subscriptions the browser no longer accepts
     */
    public function send(Collection $subscriptions, array $payload): array;

    /** The public key browsers need to subscribe; null when push is not configured. */
    public function publicKey(): ?string;
}
