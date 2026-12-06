<?php

namespace App\Policies;

use App\Models\CourseSession;
use App\Models\User;

/**
 * CDC 3.1: the Academy manager runs every session of their entities; a trainer only reaches
 * the sessions assigned to them (participants, attendance, materials).
 */
class CourseSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('courses.view') || CourseSession::query()->where('trainer_id', $user->id)->exists();
    }

    public function view(User $user, CourseSession $session): bool
    {
        return $this->teaches($user, $session) || ($user->can('courses.view') && $this->inScope($user, $session));
    }

    public function create(User $user): bool
    {
        return $user->can('courses.create');
    }

    public function update(User $user, CourseSession $session): bool
    {
        return $user->can('courses.update') && $this->inScope($user, $session);
    }

    /** Mark attendance and hand out materials: the trainer of the session or a manager. */
    public function run(User $user, CourseSession $session): bool
    {
        return $this->teaches($user, $session) || $this->update($user, $session);
    }

    public function delete(User $user, CourseSession $session): bool
    {
        return $user->can('courses.delete') && $this->inScope($user, $session) && ! $session->enrollments()->exists();
    }

    private function teaches(User $user, CourseSession $session): bool
    {
        return $session->trainer_id === $user->id;
    }

    private function inScope(User $user, CourseSession $session): bool
    {
        return $user->canAccessEntity($session->course->entity_id);
    }
}
