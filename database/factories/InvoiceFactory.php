<?php

namespace Database\Factories;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'FAC-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'entity_id' => Entity::factory(),
            'user_id' => User::factory(),
            'kind' => InvoiceKind::Full,
            'amount' => 100000,
            'status' => InvoiceStatus::Unpaid,
        ];
    }
}
