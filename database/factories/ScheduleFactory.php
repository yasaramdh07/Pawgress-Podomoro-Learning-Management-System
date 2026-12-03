<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'type' => Schedule::TYPE_STUDY,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '10:30',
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
