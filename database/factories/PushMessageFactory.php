<?php

namespace Database\Factories;

use App\Models\PushMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PushMessage> */
class PushMessageFactory extends Factory
{
    protected $model = PushMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => 'Nouvelle session',
            'body' => 'Les inscriptions sont ouvertes.',
            'url' => 'https://ilmaan.test/academy',
            'topic' => 'academy',
            'status' => 'draft',
        ];
    }
}
