<?php

namespace App\Policies;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quotes.view');
    }

    public function view(User $user, Quote $quote): bool
    {
        if ($quote->user_id === $user->id) {
            return $quote->status !== QuoteStatus::Draft;
        }

        return $user->can('quotes.view') && $user->canAccessEntity($quote->entity_id);
    }

    public function accept(User $user, Quote $quote): bool
    {
        return $quote->user_id === $user->id && $quote->status === QuoteStatus::Sent && ! $quote->isExpired();
    }

    public function create(User $user): bool
    {
        return $user->can('quotes.create');
    }

    public function update(User $user, Quote $quote): bool
    {
        return $user->can('quotes.update') && $user->canAccessEntity($quote->entity_id)
            && in_array($quote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true);
    }

    public function delete(User $user, Quote $quote): bool
    {
        return $user->can('quotes.delete') && $user->canAccessEntity($quote->entity_id) && $quote->status === QuoteStatus::Draft;
    }
}
