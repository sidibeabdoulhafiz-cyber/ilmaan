<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;

/** The participant downloads their certificate; anyone may check its code on the public page. */
class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('courses.view');
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return $certificate->enrollment->user_id === $user->id || $user->can('view', $certificate->enrollment->session);
    }

    public function create(User $user): bool
    {
        return $user->can('courses.update');
    }

    public function update(User $user, Certificate $certificate): bool
    {
        return false;
    }

    public function delete(User $user, Certificate $certificate): bool
    {
        return false;
    }
}
