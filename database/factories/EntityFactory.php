<?php

namespace Database\Factories;

use App\Enums\EntityStatus;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Entity> */
class EntityFactory extends Factory
{
    public function definition(): array
    {
        $name = 'ILMAAN '.fake()->unique()->word();

        return [
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'status' => EntityStatus::Active,
            'is_portal' => false,
            'sort_order' => 10,
        ];
    }
}
