<?php

namespace App\Policies;

use App\Models\EmailRecipient;
use App\Models\User;

/** The send log is written by the system only. */
class EmailRecipientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, EmailRecipient $recipient): bool
    {
        return $user->can('campaigns.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, EmailRecipient $recipient): bool
    {
        return false;
    }

    public function delete(User $user, EmailRecipient $recipient): bool
    {
        return false;
    }
}
