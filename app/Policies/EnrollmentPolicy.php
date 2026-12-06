<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

/** A participant only sees their own enrolments; the team sees those of the sessions it may view. */
class EnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('courses.view');
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $enrollment->user_id === $user->id || $user->can('view', $enrollment->session);
    }

    public function create(User $user): bool
    {
        return false; // participants enrol from the site
    }

    /** Attendance is marked by whoever runs the session. */
    public function update(User $user, Enrollment $enrollment): bool
    {
        return $user->can('run', $enrollment->session);
    }

    /** The satisfaction form, once the session is over, for a confirmed participant. */
    public function evaluate(User $user, Enrollment $enrollment): bool
    {
        return $enrollment->user_id === $user->id && $enrollment->isConfirmed() && $enrollment->session->ends_at->isPast();
    }

    /** Materials and the video link: confirmed participants only. */
    public function attend(User $user, Enrollment $enrollment): bool
    {
        return $enrollment->user_id === $user->id && $enrollment->isConfirmed();
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return false;
    }
}
