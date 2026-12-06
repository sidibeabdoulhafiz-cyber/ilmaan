<?php

namespace App\Policies;

use App\Models\ProductLicense;
use App\Models\User;

/** The holder uses their licence; the team of the product's entity creates codes and revokes. */
class ProductLicensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, ProductLicense $license): bool
    {
        return $license->user_id === $user->id || $user->can('view', $license->product);
    }

    public function create(User $user): bool
    {
        return $user->can('products.create');
    }

    /** Download the file and see the access link: the holder of an active licence. */
    public function use(User $user, ProductLicense $license): bool
    {
        return $license->user_id === $user->id && $license->isActive();
    }

    public function update(User $user, ProductLicense $license): bool
    {
        return $user->can('products.update') && $user->canAccessEntity($license->product->entity_id);
    }

    public function delete(User $user, ProductLicense $license): bool
    {
        return false; // revoked, never deleted
    }
}
