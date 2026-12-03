<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => null,
            'deadline' => null,
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_TODO,
            'is_private' => false,
            'completed_at' => null,
            'xp_awarded_at' => null,
        ];
    }

    public function private(): static
    {
        return $this->state(fn () => [
            'is_private' => true,
        ]);
    }

    public function done(): static
    {
        return $this->state(fn () => [
            'status' => Task::STATUS_DONE,
            'completed_at' => now(),
        ]);
    }
}
