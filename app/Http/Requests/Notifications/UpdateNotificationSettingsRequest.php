<?php

namespace App\Http\Requests\Notifications;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    private const BOOLEAN_FIELDS = [
        'alert',
        'message',
        'task_deadline',
        'timer',
        'agenda',
        'deadline_evening',
        'deadline_2h',
        'deadline_morning',
        'quiet_enabled',
        'hide_preview',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Bila dikirim dari form HTML biasa (bukan JSON), checkbox yang tidak tercentang tidak ikut terkirim
        if (! $this->isJson()) {
            $merged = [];
            foreach (self::BOOLEAN_FIELDS as $field) {
                $merged[$field] = $this->boolean($field);
            }
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'alert' => ['required', 'boolean'],
            'message' => ['required', 'boolean'],
            'task_deadline' => ['required', 'boolean'],
            'timer' => ['required', 'boolean'],
            'agenda' => ['required', 'boolean'],
            'deadline_evening' => ['required', 'boolean'],
            'deadline_2h' => ['required', 'boolean'],
            'deadline_morning' => ['required', 'boolean'],
            'quiet_enabled' => ['required', 'boolean'],
            'quiet_start' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'quiet_end' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'hide_preview' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quiet_start.regex' => 'Jam mulai harus berformat HH:MM (00:00 sampai 23:59).',
            'quiet_end.regex' => 'Jam selesai harus berformat HH:MM (00:00 sampai 23:59).',
        ];
    }
}
