<?php

namespace Database\Factories;

use App\Models\Quote;
use App\Models\QuoteLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuoteLine> */
class QuoteLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quote_id' => Quote::factory(),
            'label' => fake()->words(3, true),
            'quantity' => 1,
            'unit_price' => 100000,
        ];
    }
}
