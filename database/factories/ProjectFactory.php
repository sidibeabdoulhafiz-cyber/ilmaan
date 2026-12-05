<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\TrackingMode;
use App\Models\Entity;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bare project row; use the CreateProject action when the stages are needed.
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'PRJ-'.now()->format('Y').'-'.fake()->unique()->numerify('9###'),
            'entity_id' => Entity::factory(),
            'user_id' => User::factory(),
            'title' => fake()->words(2, true),
            'status' => ProjectStatus::Active,
            'tracking_mode' => TrackingMode::LightPreview,
            'revisions_included' => 2,
        ];
    }
}
