<?php

namespace App\Console\Commands;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\User;
use App\Notifications\BirthdayOffer;
use App\Support\LoyaltySettings;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** CDC 11.4: on their birthday, each client who gave the date receives a personal promo code by email. */
class SendBirthdayOffers extends Command
{
    protected $signature = 'loyalty:birthdays';

    protected $description = 'Email a personal birthday code to clients born today';

    public function handle(): int
    {
        $percent = LoyaltySettings::birthdayPercent();
        if ($percent === null) {
            $this->info('Birthday offer is off.');

            return self::SUCCESS;
        }

        $today = now();
        $sent = 0;
        User::query()->whereNotNull('birth_date')->get()
            ->filter(fn (User $user): bool => $user->birth_date !== null && $user->birth_date->format('m-d') === $today->format('m-d')
                || ($user->birth_date?->format('m-d') === '02-29' && ! $today->isLeapYear() && $today->format('m-d') === '02-28'))
            ->each(function (User $user) use ($percent, $today, &$sent): void {
                $label = 'Anniversaire '.$today->year.' — '.$user->id;
                if (Coupon::query()->where('label', $label)->exists()) {
                    return; // already sent this year
                }
                $coupon = Coupon::query()->create([
                    'code' => 'ANNIV-'.Str::upper(Str::random(6)),
                    'label' => $label,
                    'type' => CouponType::Percent,
                    'value' => $percent,
                    'user_id' => $user->id,
                    'max_uses' => 1,
                    'max_uses_per_client' => 1,
                    'starts_at' => $today->copy()->startOfDay(),
                    'ends_at' => $today->copy()->addDays(LoyaltySettings::birthdayValidityDays())->endOfDay(),
                    'is_active' => true,
                ]);
                $user->notify(new BirthdayOffer($coupon));
                $sent++;
            });

        $this->info($sent.' birthday offer(s) sent.');

        return self::SUCCESS;
    }
}
