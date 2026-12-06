<?php

namespace Database\Factories;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Models\EmailCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmailCampaign> */
class EmailCampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Nouvelles de décembre',
            'subject' => 'Bonjour {{prenom}}, nos nouveautés',
            'body' => "Bonjour {{prenom}},\n\nDécouvrez [nos formations](https://ilmaan.test/academy).",
            'audience' => CampaignAudience::All,
            'status' => CampaignStatus::Draft,
        ];
    }
}
