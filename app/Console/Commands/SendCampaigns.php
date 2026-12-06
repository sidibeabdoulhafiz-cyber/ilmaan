<?php

namespace App\Console\Commands;

use App\Actions\Emailing\StartCampaignRun;
use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailRecipient;
use App\Support\EmailingSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * CDC 13.1: starts due campaign runs, then sends within the daily quota (minus the share kept for
 * transactional emails) and outside quiet hours; the rest waits for the next days. Repeated campaigns
 * are rescheduled once a run is fully sent.
 */
class SendCampaigns extends Command
{
    protected $signature = 'emailing:send';

    protected $description = 'Start due campaigns and send queued campaign emails within the daily quota';

    public function handle(StartCampaignRun $start): int
    {
        EmailCampaign::query()->where('status', CampaignStatus::Scheduled->value)->where('scheduled_at', '<=', now())
            ->get()->each(fn (EmailCampaign $campaign) => $start($campaign));

        $sent = EmailingSettings::isQuietHour(now()) ? 0 : $this->sendQueued();
        $this->finishRuns();
        $this->info($sent.' email(s) sent.');

        return self::SUCCESS;
    }

    private function sendQueued(): int
    {
        $sentToday = EmailRecipient::query()->where('status', RecipientStatus::Sent->value)->where('sent_at', '>=', today())->count();
        $budget = EmailingSettings::dailyLimit() - EmailingSettings::transactionalReserve() - $sentToday;
        if ($budget <= 0) {
            return 0;
        }

        $sent = 0;
        $queued = EmailRecipient::query()->where('status', RecipientStatus::Queued->value)
            ->whereHas('campaign', fn ($q) => $q->where('status', CampaignStatus::Sending->value))
            ->with('campaign', 'user')->orderBy('id')->limit($budget)->get();

        foreach ($queued as $recipient) {
            if (! $recipient->user->email_consent) {
                $recipient->forceFill(['status' => RecipientStatus::Skipped, 'skip_reason' => 'Désinscrit'])->save();

                continue;
            }
            // The weekly cap is checked again at send time: two campaigns may have started together.
            $lastWeek = EmailRecipient::query()->where('user_id', $recipient->user_id)->where('status', RecipientStatus::Sent->value)
                ->where('sent_at', '>=', now()->subDays(7))->count();
            if ($lastWeek >= EmailingSettings::weeklyCap()) {
                $recipient->forceFill(['status' => RecipientStatus::Skipped, 'skip_reason' => 'Plafond de la semaine atteint'])->save();

                continue;
            }
            try {
                Mail::to($recipient->user)->send(new CampaignMail($recipient->campaign, $recipient->user, $recipient));
                $recipient->forceFill(['status' => RecipientStatus::Sent, 'sent_at' => now()])->save();
                $sent++;
            } catch (Throwable $e) {
                report($e);
                $recipient->forceFill(['status' => RecipientStatus::Failed])->save();
            }
        }

        return $sent;
    }

    private function finishRuns(): void
    {
        EmailCampaign::query()->where('status', CampaignStatus::Sending->value)
            ->whereDoesntHave('recipients', fn ($q) => $q->where('status', RecipientStatus::Queued->value))
            ->get()->each(function (EmailCampaign $campaign): void {
                $repeat = $campaign->repeat_every_days !== null && ($campaign->max_runs === null || $campaign->run < $campaign->max_runs);
                if (! $repeat) {
                    $campaign->forceFill(['status' => CampaignStatus::Sent])->save();

                    return;
                }

                $next = ($campaign->scheduled_at ?? now())->copy();
                do {
                    $next->addDays((int) $campaign->repeat_every_days);
                } while ($next->isPast());
                $campaign->forceFill(['status' => CampaignStatus::Scheduled, 'scheduled_at' => $next])->save();
            });
    }
}
