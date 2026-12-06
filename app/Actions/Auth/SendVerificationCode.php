<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Models\VerificationCode;
use App\Notifications\EmailVerificationCode;
use Illuminate\Support\Facades\RateLimiter;

/** Emails a new 6-digit code to the account, within the hourly send limit (CDC 13). */
class SendVerificationCode
{
    /** @return bool false when the send limit is reached */
    public function __invoke(User $user): bool
    {
        $sent = RateLimiter::attempt('verification-code:'.$user->id, VerificationCode::setting('code_sends_per_hour'), fn () => true, 3600);
        if ($sent === false) {
            return false;
        }

        $code = str_pad((string) random_int(0, 10 ** VerificationCode::DIGITS - 1), VerificationCode::DIGITS, '0', STR_PAD_LEFT);
        $minutes = VerificationCode::setting('code_validity_minutes');

        VerificationCode::query()->updateOrCreate(['user_id' => $user->id], [
            'code_hash' => VerificationCode::hash($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($minutes),
        ]);

        // Sent at once, not queued: the person is waiting for it on screen.
        $user->notifyNow(new EmailVerificationCode($code, $minutes));

        return true;
    }
}
