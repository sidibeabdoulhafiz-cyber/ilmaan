<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PortfolioItem> */
class PortfolioItemFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'entity_id' => Entity::factory(),
            'slug' => Str::slug($title),
            'title' => ucfirst($title),
            'client_name' => fake()->company(),
            'category' => 'Logo',
            'sector' => 'Restauration',
            'mission' => fake()->sentence(12),
            'deliverables' => ['Logo', 'Charte'],
        ];
    }
}
