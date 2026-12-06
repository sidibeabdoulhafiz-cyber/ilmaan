<?php

namespace Database\Factories;

use App\Enums\RewardBeneficiary;
use App\Enums\RewardKind;
use App\Models\RewardRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RewardRule> */
class RewardRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Crédit au parrain',
            'beneficiary' => RewardBeneficiary::Referrer,
            'kind' => RewardKind::Credit,
            'amount' => 1000,
            'is_active' => true,
        ];
    }
}
