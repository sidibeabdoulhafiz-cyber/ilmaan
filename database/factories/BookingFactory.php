<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $start = now()->addDays(10)->startOfDay();

        return [
            'number' => 'RES-'.now()->format('Y').'-'.Str::upper(Str::random(6)),
            'space_id' => Space::factory(),
            'entity_id' => fn (array $attributes) => Space::query()->find($attributes['space_id'])?->entity_id,
            'user_id' => User::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDay(),
            'status' => BookingStatus::Requested,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => BookingStatus::Confirmed, 'confirmed_at' => now()]);
    }
}
