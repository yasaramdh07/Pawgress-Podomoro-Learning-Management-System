<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'alert',
    'message',
    'task_deadline',
    'timer',
    'agenda',
    'deadline_evening',
    'deadline_2h',
    'deadline_morning',
    'quiet_enabled',
    'quiet_start',
    'quiet_end',
    'hide_preview',
])]
class NotificationSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alert' => 'boolean',
            'message' => 'boolean',
            'task_deadline' => 'boolean',
            'timer' => 'boolean',
            'agenda' => 'boolean',
            'deadline_evening' => 'boolean',
            'deadline_2h' => 'boolean',
            'deadline_morning' => 'boolean',
            'quiet_enabled' => 'boolean',
            'hide_preview' => 'boolean',
        ];
    }

    public static function forUser(User $user): self
    {
        $defaults = config('pawgress.push.defaults', []);

        return static::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            [
                'alert' => (bool) ($defaults['alert'] ?? true),
                'message' => (bool) ($defaults['message'] ?? true),
                'task_deadline' => (bool) ($defaults['task_deadline'] ?? true),
                'timer' => (bool) ($defaults['timer'] ?? true),
                'agenda' => (bool) ($defaults['agenda'] ?? false),
                'deadline_evening' => (bool) ($defaults['deadline_evening'] ?? true),
                'deadline_2h' => (bool) ($defaults['deadline_2h'] ?? true),
                'deadline_morning' => (bool) ($defaults['deadline_morning'] ?? false),
                'quiet_enabled' => (bool) ($defaults['quiet_enabled'] ?? true),
                'quiet_start' => (string) ($defaults['quiet_start'] ?? '22:00'),
                'quiet_end' => (string) ($defaults['quiet_end'] ?? '06:00'),
                'hide_preview' => (bool) ($defaults['hide_preview'] ?? false),
            ]
        );
    }

    public function isTypeEnabled(string $type): bool
    {
        return match ($type) {
            NotificationLog::TYPE_TEST => true,
            NotificationLog::TYPE_ALERT => (bool) $this->alert,
            NotificationLog::TYPE_MESSAGE => (bool) $this->message,
            NotificationLog::TYPE_TASK_DEADLINE => (bool) $this->task_deadline,
            NotificationLog::TYPE_TIMER => (bool) $this->timer,
            NotificationLog::TYPE_AGENDA => (bool) $this->agenda,
            default => false,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
