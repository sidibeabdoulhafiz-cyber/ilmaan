<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = 'Réussir son logo en '.fake()->unique()->numberBetween(3, 999).' étapes';

        return [
            'entity_id' => fn () => Entity::query()->where('slug', 'creative')->value('id') ?? Entity::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'body' => "Un bon logo se lit en une seconde.\n\n## Commencer simple\n\nUne forme, deux couleurs, une police.",
            'is_published' => true,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['is_published' => false, 'published_at' => null]);
    }
}
