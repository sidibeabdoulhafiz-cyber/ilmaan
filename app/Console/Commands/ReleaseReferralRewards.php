<?php

namespace App\Console\Commands;

use App\Actions\Referrals\AcquireReward;
use App\Actions\Referrals\ExpireReward;
use App\Enums\RewardGrantStatus;
use App\Models\RewardGrant;
use Illuminate\Console\Command;

/** CDC 11.2: rewards past their safety delay become credit; credit past its validity expires. */
class ReleaseReferralRewards extends Command
{
    protected $signature = 'referrals:release';

    protected $description = 'Acquire referral rewards after the safety delay and expire old credit';

    public function handle(AcquireReward $acquire, ExpireReward $expire): int
    {
        $acquired = RewardGrant::query()->where('status', RewardGrantStatus::Pending->value)
            ->where('needs_review', false)->where('available_at', '<=', now())->get()
            ->filter(fn (RewardGrant $grant): bool => $acquire($grant))->count();

        $expired = RewardGrant::query()->where('status', RewardGrantStatus::Acquired->value)
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())->get()
            ->filter(fn (RewardGrant $grant): bool => $expire($grant))->count();

        $this->info($acquired.' reward(s) acquired, '.$expired.' expired.');

        return self::SUCCESS;
    }
}
