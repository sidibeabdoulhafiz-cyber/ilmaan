<?php

namespace App\Console\Commands;

use App\Enums\CampaignStatus;
use App\Jobs\SendPushMessage;
use App\Models\PushMessage;
use Illuminate\Console\Command;

/** CDC 13.2: hands every notification whose time has come to the queue. */
class SendPushMessages extends Command
{
    protected $signature = 'push:send';

    protected $description = 'Queue the push notifications whose scheduled time has come';

    public function handle(): int
    {
        $due = PushMessage::query()->where('status', CampaignStatus::Scheduled->value)->where('scheduled_at', '<=', now())->get();
        foreach ($due as $message) {
            $message->forceFill(['status' => CampaignStatus::Sending])->save();
            SendPushMessage::dispatch($message->id);
        }
        $this->info($due->count().' notification(s) queued.');

        return self::SUCCESS;
    }
}
