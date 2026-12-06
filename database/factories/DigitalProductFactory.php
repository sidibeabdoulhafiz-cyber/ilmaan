<?php

namespace Database\Factories;

use App\Models\DigitalProduct;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<DigitalProduct> */
class DigitalProductFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Guide '.fake()->unique()->words(2, true);

        return [
            'entity_id' => Entity::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'tagline' => 'Le guide pratique pour démarrer.',
            'features' => ['Guide PDF', 'Modèles prêts à l’emploi'],
            'price' => 10000,
            'file_path' => 'products/guide.pdf',
            'is_published' => true,
        ];
    }
}
