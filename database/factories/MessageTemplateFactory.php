<?php

namespace Database\Factories;

use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MessageTemplate> */
class MessageTemplateFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Newsletter', 'subject' => 'Les nouvelles du mois', 'body' => 'Bonjour {{prenom}},'];
    }
}
