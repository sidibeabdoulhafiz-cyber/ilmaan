<?php

namespace App\Services\Push;

use App\Contracts\PushSender;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** CDC 13.2: standard Web Push signed with the application's VAPID keys; browsers relay the messages themselves. */
class WebPushSender implements PushSender
{
    public function __construct(
        private readonly string $publicKey,
        private readonly string $privateKey,
        private readonly string $subject,
    ) {}

    public function send(Collection $subscriptions, array $payload): array
    {
        $webPush = new WebPush(['VAPID' => ['subject' => $this->subject, 'publicKey' => $this->publicKey, 'privateKey' => $this->privateKey]], ['TTL' => 86400, 'urgency' => 'normal']);
        $ids = [];
        foreach ($subscriptions as $subscription) {
            $ids[$subscription->endpoint] = $subscription->id;
            $webPush->queueNotification(new Subscription($subscription->endpoint, $subscription->public_key, $subscription->auth_token, $subscription->content_encoding), (string) json_encode($payload));
        }

        $result = ['sent' => 0, 'failed' => 0, 'expired' => []];
        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $result['sent']++;
            } elseif ($report->isSubscriptionExpired()) {
                $result['expired'][] = $ids[$report->getEndpoint()] ?? 0;
            } else {
                $result['failed']++;
            }
        }
        $result['expired'] = array_values(array_filter($result['expired']));

        return $result;
    }

    public function publicKey(): ?string
    {
        return $this->publicKey;
    }
}
