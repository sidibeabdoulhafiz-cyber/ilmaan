<?php

namespace Database\Factories;

use App\Enums\LogoType;
use App\Models\LogoBandItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LogoBandItem> */
class LogoBandItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'logo_path' => 'logos/'.fake()->uuid().'.webp',
            'logo_width' => 240,
            'logo_height' => 80,
            'url' => null,
            'type' => LogoType::Client,
            'logo_on_dark' => false,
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
