<?php

namespace Database\Factories;

use App\Enums\PriceUnit;
use App\Enums\SpaceKind;
use App\Models\Entity;
use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Space> */
class SpaceFactory extends Factory
{
    protected $model = Space::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = 'Salle '.fake()->unique()->numberBetween(1, 9999);

        return [
            'entity_id' => fn () => Entity::query()->where('slug', 'sawa')->value('id') ?? Entity::factory(),
            'kind' => SpaceKind::Venue,
            'name' => $name,
            'slug' => Str::slug($name),
            'capacity' => 100,
            'price' => 200000,
            'price_unit' => PriceUnit::Day,
            'deposit_percent' => 50,
            'is_published' => true,
        ];
    }

    public function hourly(): static
    {
        return $this->state(['kind' => SpaceKind::Field, 'price' => 25000, 'price_unit' => PriceUnit::Hour, 'capacity' => 22]);
    }

    public function nightly(): static
    {
        return $this->state(['kind' => SpaceKind::Room, 'price' => 30000, 'price_unit' => PriceUnit::Night, 'capacity' => 2]);
    }
}
