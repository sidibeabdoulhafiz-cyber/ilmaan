<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/** CDC 5: « Conseils » articles, within the staff member's entities. */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('posts.view');
    }

    public function view(User $user, Post $post): bool
    {
        return $user->can('posts.view') && $user->canAccessEntity($post->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('posts.create');
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can('posts.update') && $user->canAccessEntity($post->entity_id);
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->can('posts.publish') && $user->canAccessEntity($post->entity_id);
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->can('posts.delete') && $user->canAccessEntity($post->entity_id);
    }
}
