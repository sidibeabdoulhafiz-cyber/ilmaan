<?php

namespace App\Policies;

use App\Models\PortfolioAlbum;
use App\Models\User;

/** Albums follow the rights on their case study. */
class PortfolioAlbumPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portfolio.view');
    }

    public function view(User $user, PortfolioAlbum $album): bool
    {
        return $user->can('view', $album->item);
    }

    public function create(User $user): bool
    {
        return $user->can('portfolio.update');
    }

    public function update(User $user, PortfolioAlbum $album): bool
    {
        return $user->can('update', $album->item);
    }

    public function delete(User $user, PortfolioAlbum $album): bool
    {
        return $user->can('update', $album->item);
    }

    public function reorder(User $user): bool
    {
        return $user->can('portfolio.update');
    }
}
