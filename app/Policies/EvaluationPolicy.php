<?php

namespace App\Policies;

use App\Models\Evaluation;
use App\Models\User;

/** Satisfaction answers are read by the team of the session, never edited. */
class EvaluationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('courses.view');
    }

    public function view(User $user, Evaluation $evaluation): bool
    {
        return $user->can('view', $evaluation->enrollment->session);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Evaluation $evaluation): bool
    {
        return false;
    }

    public function delete(User $user, Evaluation $evaluation): bool
    {
        return false;
    }
}
