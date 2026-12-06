<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VerificationCode;

/** Codes are handled by the sign-up flow only: nobody lists, reads or edits them. */
class VerificationCodePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, VerificationCode $code): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, VerificationCode $code): bool
    {
        return false;
    }

    public function delete(User $user, VerificationCode $code): bool
    {
        return false;
    }
}
