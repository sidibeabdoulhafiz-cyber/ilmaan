<?php

namespace Database\Factories;

use App\Enums\PartnerKind;
use App\Enums\PartnerStatus;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerProfile> */
class PartnerProfileFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'organization' => 'École Horizon', 'kind' => PartnerKind::School, 'status' => PartnerStatus::Pending];
    }

    public function active(): static
    {
        return $this->state(['status' => PartnerStatus::Active, 'approved_at' => now()]);
    }
}
