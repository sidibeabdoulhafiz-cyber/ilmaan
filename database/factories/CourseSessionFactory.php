<?php

namespace Database\Factories;

use App\Enums\SessionMode;
use App\Enums\SessionStatus;
use App\Models\Course;
use App\Models\CourseSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CourseSession> */
class CourseSessionFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addWeeks(2)->setTime(9, 0);

        return [
            'course_id' => Course::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(3),
            'timezone' => 'Africa/Abidjan',
            'mode' => SessionMode::Online,
            'meeting_url' => 'https://visio.example.test/session',
            'capacity' => 20,
            'status' => SessionStatus::Scheduled,
        ];
    }

    /** A session that has just ended. */
    public function ended(): static
    {
        return $this->state(['starts_at' => now()->subHours(4), 'ends_at' => now()->subHour()]);
    }
}
