<?php

namespace App\Policies;

use App\Models\PortfolioItem;
use App\Models\User;

/** Staff of the entity edit case studies; publishing is a separate right (an editor changes texts and images without publishing). */
class PortfolioItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portfolio.view');
    }

    public function view(User $user, PortfolioItem $item): bool
    {
        return $user->can('portfolio.view') && $user->canAccessEntity($item->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('portfolio.create');
    }

    public function update(User $user, PortfolioItem $item): bool
    {
        return $user->can('portfolio.update') && $user->canAccessEntity($item->entity_id);
    }

    public function publish(User $user, PortfolioItem $item): bool
    {
        return $user->can('portfolio.publish') && $user->canAccessEntity($item->entity_id);
    }

    public function delete(User $user, PortfolioItem $item): bool
    {
        return $user->can('portfolio.delete') && $user->canAccessEntity($item->entity_id);
    }

    /** A heart: any signed-in account, on a published case study. */
    public function react(User $user, PortfolioItem $item): bool
    {
        return $item->isPublished();
    }
}
