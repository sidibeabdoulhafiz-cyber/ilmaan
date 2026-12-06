<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordRules;

    /** @param  array<string, mixed>  $input */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, ['password' => $this->passwordRules()])->validate();

        // The reset link reached the mailbox: the address is confirmed too.
        $user->forceFill(['password' => $input['password'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();
    }
}
