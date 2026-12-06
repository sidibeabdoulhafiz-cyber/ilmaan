<?php

namespace Database\Factories;

use App\Models\PartnerTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerTier> */
class PartnerTierFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Bronze', 'min_referrals' => 1];
    }
}
