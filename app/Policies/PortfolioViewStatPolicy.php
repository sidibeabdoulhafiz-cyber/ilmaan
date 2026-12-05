<?php

namespace App\Policies;

use App\Models\PortfolioViewStat;
use App\Models\User;

/** Anonymous daily totals: read by portfolio staff, written only by the view counter. */
class PortfolioViewStatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portfolio.view');
    }

    public function view(User $user, PortfolioViewStat $stat): bool
    {
        return $user->can('portfolio.view');
    }
}
