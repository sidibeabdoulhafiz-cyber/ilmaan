<?php

namespace App\Policies;

use App\Models\PaymentProof;
use App\Models\User;

/** CDC 12, plan B: transfer receipts are checked by the people in charge of payments. */
class PaymentProofPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, PaymentProof $record): bool
    {
        return $user->can('payments.view') || $record->user_id === $user->id;
    }

    public function update(User $user, PaymentProof $record): bool
    {
        return $user->can('payments.update');
    }
}
