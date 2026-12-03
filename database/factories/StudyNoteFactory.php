<?php

namespace Database\Factories;

use App\Models\StudyNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyNote>
 */
class StudyNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'session_id' => null,
            'subject' => 'Algoritma',
            'material' => fake()->sentence(3),
            'progress_percent' => 50,
            'content' => fake()->paragraph(),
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
