<?php

namespace App\Policies;

use App\Models\Testimonial;
use App\Models\User;

/** Testimonials are part of the showcase: the portfolio rights apply, within the staff member's entities. */
class TestimonialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portfolio.view');
    }

    public function view(User $user, Testimonial $testimonial): bool
    {
        return $user->can('portfolio.view') && $user->canAccessEntity($testimonial->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('portfolio.create');
    }

    public function update(User $user, Testimonial $testimonial): bool
    {
        return $user->can('portfolio.update') && $user->canAccessEntity($testimonial->entity_id);
    }

    public function publish(User $user, Testimonial $testimonial): bool
    {
        return $user->can('portfolio.publish') && $user->canAccessEntity($testimonial->entity_id);
    }

    public function delete(User $user, Testimonial $testimonial): bool
    {
        return $user->can('portfolio.delete') && $user->canAccessEntity($testimonial->entity_id);
    }
}
