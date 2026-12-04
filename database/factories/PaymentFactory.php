<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'gateway' => 'fake',
            'idempotency_key' => (string) Str::uuid(),
            'amount' => 100000,
            'currency' => 'XOF',
            'status' => PaymentStatus::Pending,
        ];
    }
}
