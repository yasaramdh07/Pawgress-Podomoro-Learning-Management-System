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
            'is_shared' => false,
            'updated_by' => null,
            'lock_version' => 0,
        ];
    }

    public function private(): static
    {
        return $this->state(fn () => [
            'is_private' => true,
            'is_shared' => false,
        ]);
    }

    public function shared(): static
    {
        return $this->state(fn () => [
            'is_shared' => true,
            'is_private' => false,
        ]);
    }
}
