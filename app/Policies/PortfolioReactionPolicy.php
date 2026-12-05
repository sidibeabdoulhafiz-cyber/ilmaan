<?php

namespace App\Policies;

use App\Models\PortfolioReaction;
use App\Models\User;

/** Hearts are created through the public toggle only; each account sees its own. */
class PortfolioReactionPolicy
{
    public function view(User $user, PortfolioReaction $reaction): bool
    {
        return $reaction->user_id === $user->id;
    }

    public function delete(User $user, PortfolioReaction $reaction): bool
    {
        return $reaction->user_id === $user->id;
    }
}
