<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Testimonial> */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'author_name' => fake()->name(),
            'author_role' => fake()->jobTitle(),
            'quote' => fake()->sentence(18),
            'photo_path' => null,
            'rating' => null,
            'display_consent' => false,
            'is_published' => false,
            'sort_order' => 0,
        ];
    }

    public function shown(): static
    {
        return $this->state(['display_consent' => true, 'is_published' => true]);
    }
}
