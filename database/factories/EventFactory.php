<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'date' => jkt_today()->toDateString(),
            'start_time' => '13:00',
            'end_time' => '14:00',
            'notes' => null,
            'is_private' => false,
        ];
    }

    public function private(): static
    {
        return $this->state(fn () => [
            'is_private' => true,
        ]);
    }
}
