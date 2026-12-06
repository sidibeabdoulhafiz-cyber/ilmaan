<?php

namespace Database\Factories;

use App\Enums\RewardGrantStatus;
use App\Models\Referral;
use App\Models\RewardGrant;
use App\Models\RewardRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RewardGrant> */
class RewardGrantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reward_rule_id' => RewardRule::factory(),
            'referral_id' => Referral::factory(),
            'user_id' => fn (array $attributes) => Referral::query()->findOrFail($attributes['referral_id'])->referrer_id,
            'amount' => 1000,
            'status' => RewardGrantStatus::Pending,
            'available_at' => now(),
        ];
    }
}
