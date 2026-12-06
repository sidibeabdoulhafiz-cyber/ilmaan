<?php

namespace App\Policies;

use App\Models\DigitalProduct;
use App\Models\User;

/** CDC 9.3: digital products, within the staff member's entities. */
class DigitalProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, DigitalProduct $product): bool
    {
        return $user->can('products.view') && $user->canAccessEntity($product->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('products.create');
    }

    public function update(User $user, DigitalProduct $product): bool
    {
        return $user->can('products.update') && $user->canAccessEntity($product->entity_id);
    }

    public function publish(User $user, DigitalProduct $product): bool
    {
        return $user->can('products.publish') && $user->canAccessEntity($product->entity_id);
    }

    /** A product someone holds is unpublished, never deleted. */
    public function delete(User $user, DigitalProduct $product): bool
    {
        return $user->can('products.delete') && $user->canAccessEntity($product->entity_id) && ! $product->licenses()->exists();
    }
}
