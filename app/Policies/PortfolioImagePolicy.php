<?php

namespace App\Policies;

use App\Models\PortfolioImage;
use App\Models\User;

/** Images follow the rights on their case study. */
class PortfolioImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portfolio.view');
    }

    public function view(User $user, PortfolioImage $image): bool
    {
        return $user->can('view', $image->album->item);
    }

    public function create(User $user): bool
    {
        return $user->can('portfolio.update');
    }

    public function update(User $user, PortfolioImage $image): bool
    {
        return $user->can('update', $image->album->item);
    }

    public function delete(User $user, PortfolioImage $image): bool
    {
        return $user->can('update', $image->album->item);
    }

    public function reorder(User $user): bool
    {
        return $user->can('portfolio.update');
    }
}
