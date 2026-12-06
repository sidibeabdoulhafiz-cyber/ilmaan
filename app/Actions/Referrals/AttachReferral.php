<?php

namespace App\Actions\Referrals;

use App\Enums\ReferralStatus;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;

/**
 * CDC 11.2: a new account that signed up with a code becomes that person's referee. Self-referral
 * (same account, or a sign-up from the referrer's own browser) is kept as refused, so the team can see it in the log.
 * The same phone number is already impossible: a number belongs to one account.
 */
class AttachReferral
{
    public function __invoke(User $referee, ?string $code, ?string $ip, mixed $deviceCookie = null): ?Referral
    {
        $code = ReferralCode::normalize($code);
        if ($code === '' || Referral::query()->where('referee_id', $referee->id)->exists()) {
            return null;
        }

        $referralCode = ReferralCode::query()->where('code', $code)->where('is_active', true)->first();
        if ($referralCode === null || $referralCode->user_id === $referee->id) {
            return null;
        }

        $sameDevice = is_string($deviceCookie) && hash_equals($referralCode->code, $deviceCookie);
        $referral = Referral::query()->create([
            'referral_code_id' => $referralCode->id,
            'referrer_id' => $referralCode->user_id,
            'referee_id' => $referee->id,
            'status' => $sameDevice ? ReferralStatus::Rejected : ReferralStatus::Registered,
            'signup_ip' => $ip,
            'note' => $sameDevice ? 'Inscription depuis l’appareil du parrain.' : null,
        ]);

        if ($sameDevice) {
            logger()->warning('referral refused: same device', ['referral' => $referral->id]);
        }

        return $referral;
    }
}
