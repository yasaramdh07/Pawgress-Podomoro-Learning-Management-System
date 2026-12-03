<?php

namespace Database\Factories;

use App\Models\FocusSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FocusSession>
 */
class FocusSessionFactory extends Factory
{
    public function definition(): array
    {
        $now = now();

        return [
            'user_id' => User::factory(),
            'task_id' => null,
            'subject' => null,
            'planned_focus_min' => 25,
            'planned_break_min' => 5,
            'long_break_min' => 15,
            'cycles_target' => 4,
            'cycles_done' => 0,
            'status' => FocusSession::STATUS_ACTIVE,
            'phase' => FocusSession::PHASE_FOCUS,
            'phase_started_at' => $now,
            'phase_ends_at' => $now->copy()->addMinutes(25),
            'paused_remaining_sec' => null,
            'actual_focus_sec' => 0,
            'started_at' => $now,
            'ended_at' => null,
            'xp_earned' => 0,
        ];
    }
}
