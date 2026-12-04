<?php

namespace Database\Factories;

use App\Enums\QuoteStatus;
use App\Models\Entity;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Quote> */
class QuoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'DEV-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'entity_id' => Entity::factory(),
            'user_id' => User::factory(),
            'status' => QuoteStatus::Draft,
            'deposit_percent' => 50,
            'total' => 0,
        ];
    }

    public function sent(): static
    {
        return $this->state(['status' => QuoteStatus::Sent, 'sent_at' => now(), 'valid_until' => now()->addDays(14)]);
    }

    /** Adds one line and recomputes the total. */
    public function withLine(int $unitPrice = 200000, int $quantity = 1): static
    {
        return $this->afterCreating(function (Quote $quote) use ($unitPrice, $quantity): void {
            QuoteLine::query()->create(['quote_id' => $quote->id, 'label' => 'Identité visuelle', 'quantity' => $quantity, 'unit_price' => $unitPrice]);
            $quote->recalculate();
        });
    }
}
