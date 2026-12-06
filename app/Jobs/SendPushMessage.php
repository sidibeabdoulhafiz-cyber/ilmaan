<?php

namespace App\Jobs;

use App\Contracts\PushSender;
use App\Enums\CampaignStatus;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * CDC 13, 13.2: sends one notification to every browser subscribed to its topic, in batches, the people most
 * active on the message's entity first; subscriptions the browser no longer accepts are deleted.
 */
class SendPushMessage implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(public readonly int $messageId) {}

    public function handle(PushSender $sender): void
    {
        $message = PushMessage::find($this->messageId);
        if ($message === null || $message->status !== CampaignStatus::Sending) {
            return;
        }

        $ids = self::audience($message)->pluck('push_subscriptions.id');
        foreach ($ids->chunk(max(1, (int) config('services.webpush.batch_size', 100))) as $chunk) {
            if ($message->fresh()?->status !== CampaignStatus::Sending) {
                return; // cancelled meanwhile
            }
            $subscriptions = PushSubscription::query()->whereKey($chunk->all())->get();
            $report = $sender->send($subscriptions, $message->payload());

            PushSubscription::query()->whereKey($report['expired'])->delete();
            PushSubscription::query()->whereKey(array_diff($chunk->all(), $report['expired']))->update(['last_sent_at' => now()]);
            $message->increment('sent_count', $report['sent']);
            $message->increment('failed_count', $report['failed']);
            $message->increment('expired_count', count($report['expired']));
        }

        $message->forceFill(['status' => CampaignStatus::Sent])->save();
    }

    /**
     * Subscriptions to the message's topic, ordered by the owner's activity on its entity over 90 days (CDC 13: branch affinity).
     *
     * @return Builder<PushSubscription>
     */
    public static function audience(PushMessage $message): Builder
    {
        $query = PushSubscription::query()->forTopic($message->topic)->select('push_subscriptions.*');
        if ($message->entity_id === null) {
            return $query->orderBy('push_subscriptions.id');
        }

        $affinity = DB::table('user_activity')->selectRaw('user_id, SUM(views) + 5 * SUM(actions) AS score')
            ->where('entity_id', $message->entity_id)->where('day', '>=', today()->subDays(90)->toDateString())->groupBy('user_id');

        return $query->leftJoinSub($affinity, 'affinity', 'affinity.user_id', '=', 'push_subscriptions.user_id')
            ->orderByRaw('COALESCE(affinity.score, 0) DESC')->orderBy('push_subscriptions.id');
    }
}
