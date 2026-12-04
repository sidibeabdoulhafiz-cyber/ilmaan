<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/** A client only ever sees their own invoices; staff need the permission and the entity scope. */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $invoice->user_id === $user->id
            || ($user->can('invoices.view') && $user->canAccessEntity($invoice->entity_id));
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $invoice->user_id === $user->id && $invoice->status->isPayable();
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.create');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.update') && $user->canAccessEntity($invoice->entity_id);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
