<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Formation '.fake()->unique()->words(2, true);

        return [
            'entity_id' => Entity::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'tagline' => 'Une journée pratique pour passer à l’action.',
            'outcomes' => ['Comprendre les bases', 'Mettre en pratique'],
            'duration_label' => '1 jour',
            'price' => 50000,
            'is_published' => true,
        ];
    }
}
