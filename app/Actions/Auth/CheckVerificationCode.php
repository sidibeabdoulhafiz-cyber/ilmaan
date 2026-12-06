<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Confirms the account's email with its code: wrong, expired or over-tried codes are refused (CDC 13). */
class CheckVerificationCode
{
    public function __invoke(User $user, string $code): void
    {
        // The try is counted inside the transaction; the refusal is thrown after it, so the count is kept.
        $outcome = DB::transaction(function () use ($user, $code): int|string {
            $live = VerificationCode::query()->where('user_id', $user->id)->lockForUpdate()->first();
            $max = VerificationCode::setting('code_max_attempts');

            if ($live === null || $live->expires_at->isPast() || $live->attempts >= $max) {
                return 'expired';
            }
            if (! $live->matches($code)) {
                $live->increment('attempts');

                return $max - $live->attempts; // tries left
            }

            $live->delete();

            return $user->markEmailAsVerified() ? 'verified' : 'done';
        });

        if (is_int($outcome)) {
            throw ValidationException::withMessages(['code' => $outcome > 0 ? trans_choice('auth_ui.code_wrong', $outcome, ['count' => $outcome]) : __('auth_ui.code_expired')]);
        }
        if ($outcome === 'expired') {
            throw ValidationException::withMessages(['code' => __('auth_ui.code_expired')]);
        }
        if ($outcome === 'verified') {
            event(new Verified($user));
        }
    }
}
