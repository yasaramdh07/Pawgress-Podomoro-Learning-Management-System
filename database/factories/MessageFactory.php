<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sender_id' => User::factory(),
            'receiver_id' => User::factory(),
            'body' => fake()->sentence(),
            'read_at' => null,
            'kind' => Message::KIND_MESSAGE,
            'alert_type' => null,
            'task_id' => null,
            'shown_at' => null,
            'reply_code' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn () => [
            'read_at' => now(),
        ]);
    }

    public function alert(string $type = Message::ALERT_ENCOURAGE): static
    {
        return $this->state(fn () => [
            'kind' => Message::KIND_ALERT,
            'alert_type' => $type,
        ]);
    }
}
