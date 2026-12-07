<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Page> */
class PageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'title' => fake()->sentence(3),
            'slug' => fake()->unique()->slug(2),
            'blocks' => [['type' => 'text_image', 'data' => ['title' => 'Bienvenue', 'text' => fake()->paragraph()]]],
            'is_published' => false,
        ];
    }

    public function live(): static
    {
        return $this->state(['is_published' => true]);
    }
}
