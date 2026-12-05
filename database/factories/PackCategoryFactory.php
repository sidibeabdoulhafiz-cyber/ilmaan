<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\PackCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PackCategory> */
class PackCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return ['entity_id' => Entity::factory(), 'name' => $name, 'slug' => Str::slug($name)];
    }
}
