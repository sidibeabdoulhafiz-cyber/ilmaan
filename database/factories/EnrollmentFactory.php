<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_session_id' => CourseSession::factory(),
            'user_id' => User::factory(),
            'seats' => 1,
            'status' => EnrollmentStatus::Pending,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => EnrollmentStatus::Confirmed, 'confirmed_at' => now()]);
    }
}
