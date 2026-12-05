<?php

namespace Database\Factories;

use App\Enums\AnnouncementKind;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kind' => AnnouncementKind::TopBar,
            'title' => fake()->sentence(4),
            'tone' => 'dark',
            'frequency' => 'always',
            'audience' => 'all',
            'device' => 'all',
            'is_published' => true,
        ];
    }
}
