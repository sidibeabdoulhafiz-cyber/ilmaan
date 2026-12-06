<?php

namespace Database\Factories;

use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReferralCode> */
class ReferralCodeFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'code' => ReferralCode::newCode(fake()->firstName())];
    }
}
