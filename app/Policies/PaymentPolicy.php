<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/** Payments are written only by the payment flow: read-only in the back-office. */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $payment->invoice->user_id === $user->id
            || ($user->can('payments.view') && $user->canAccessEntity($payment->invoice->entity_id));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }
}
