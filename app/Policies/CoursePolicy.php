<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/** CDC 9.3: courses of the catalogue, within the staff member's entities. */
class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('courses.view');
    }

    public function view(User $user, Course $course): bool
    {
        return $user->can('courses.view') && $user->canAccessEntity($course->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->can('courses.create');
    }

    public function update(User $user, Course $course): bool
    {
        return $user->can('courses.update') && $user->canAccessEntity($course->entity_id);
    }

    public function publish(User $user, Course $course): bool
    {
        return $user->can('courses.publish') && $user->canAccessEntity($course->entity_id);
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->can('courses.delete') && $user->canAccessEntity($course->entity_id) && ! $course->sessions()->has('enrollments')->exists();
    }
}
