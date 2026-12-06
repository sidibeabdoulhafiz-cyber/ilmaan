<?php

namespace App\Actions\Academy;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Notifications\EnrollmentConfirmed;

/** Confirms a seat once (paid, or free) and tells the participant how to join. */
class ConfirmEnrollment
{
    public function __invoke(Enrollment $enrollment): void
    {
        $confirmed = Enrollment::query()->whereKey($enrollment->id)->where('status', EnrollmentStatus::Pending->value)
            ->update(['status' => EnrollmentStatus::Confirmed->value, 'confirmed_at' => now()]);

        if ($confirmed === 1) {
            $enrollment->refresh()->participant->notify(new EnrollmentConfirmed($enrollment));
        }
    }
}
