<?php

namespace Database\Factories;

use App\Models\LegalPage;
use App\Models\LegalPageVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LegalPageVersion> */
class LegalPageVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'legal_page_id' => LegalPage::factory(),
            'number' => 1,
            'body' => "## Article 1\n\n".fake()->paragraph(),
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()->subDay()]);
    }
}
