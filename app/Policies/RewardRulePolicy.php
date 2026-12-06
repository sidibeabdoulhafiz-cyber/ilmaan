<?php

namespace App\Policies;

use App\Models\RewardRule;
use App\Models\User;

/** Reward rules (CDC 11.2). A rule for every entity is reserved to staff who see them all; a used rule is switched off, not deleted. */
class RewardRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('referrals.view');
    }

    public function view(User $user, RewardRule $rule): bool
    {
        return $user->can('referrals.view') && $this->inScope($user, $rule);
    }

    public function create(User $user): bool
    {
        return $user->can('referrals.create');
    }

    public function update(User $user, RewardRule $rule): bool
    {
        return $user->can('referrals.update') && $this->inScope($user, $rule);
    }

    public function delete(User $user, RewardRule $rule): bool
    {
        return $user->can('referrals.delete') && $this->inScope($user, $rule) && ! $rule->grants()->exists();
    }

    private function inScope(User $user, RewardRule $rule): bool
    {
        return $rule->entity_id === null ? $user->accessibleEntityIds() === null : $user->canAccessEntity($rule->entity_id);
    }
}
