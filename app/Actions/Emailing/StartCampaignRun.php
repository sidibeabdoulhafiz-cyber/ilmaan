<?php

namespace App\Actions\Emailing;

use App\Enums\CampaignStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RecipientStatus;
use App\Models\EmailCampaign;
use App\Models\EmailRecipient;
use App\Models\Invoice;
use App\Models\User;
use App\Support\EmailingSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens one run of a campaign: one log line per contact of the segment, queued — or skipped when the
 * weekly cap is reached or, for a repeated campaign, when the contact already acted (clicked or paid).
 */
class StartCampaignRun
{
    public function __construct(private readonly CampaignAudienceQuery $audience) {}

    public function __invoke(EmailCampaign $campaign): void
    {
        DB::transaction(function () use ($campaign): void {
            /** @var EmailCampaign $locked */
            $locked = EmailCampaign::query()->lockForUpdate()->findOrFail($campaign->id);
            if ($locked->status !== CampaignStatus::Scheduled) {
                return;
            }

            $run = $locked->run + 1;
            $locked->forceFill(['run' => $run, 'status' => CampaignStatus::Sending])->save();
            $firstRunAt = EmailRecipient::query()->where('email_campaign_id', $locked->id)->min('created_at');

            $this->audience->forCampaign($locked)->select('users.id')->orderBy('users.id')
                ->chunkById(500, function ($users) use ($locked, $run, $firstRunAt): void {
                    foreach ($users as $user) {
                        /** @var User $user */
                        $reason = $this->skipReason($locked, $user->id, $run, $firstRunAt);
                        EmailRecipient::query()->create([
                            'email_campaign_id' => $locked->id,
                            'user_id' => $user->id,
                            'run' => $run,
                            'token' => Str::random(40),
                            'status' => $reason === null ? RecipientStatus::Queued : RecipientStatus::Skipped,
                            'skip_reason' => $reason,
                        ]);
                    }
                }, 'users.id', 'id');
        });
    }

    private function skipReason(EmailCampaign $campaign, int $userId, int $run, mixed $firstRunAt): ?string
    {
        if ($run > 1 && $campaign->stop_when_acted) {
            $clicked = EmailRecipient::query()->where('email_campaign_id', $campaign->id)->where('user_id', $userId)->whereNotNull('clicked_at')->exists();
            $paid = $firstRunAt !== null && Invoice::query()->where('user_id', $userId)
                ->where('status', InvoiceStatus::Paid->value)->where('paid_at', '>=', $firstRunAt)->exists();
            if ($clicked || $paid) {
                return 'A déjà agi';
            }
        }

        $lastWeek = EmailRecipient::query()->where('user_id', $userId)->where('status', RecipientStatus::Sent->value)
            ->where('sent_at', '>=', now()->subDays(7))->count();

        return $lastWeek >= EmailingSettings::weeklyCap() ? 'Plafond de la semaine atteint' : null;
    }
}
