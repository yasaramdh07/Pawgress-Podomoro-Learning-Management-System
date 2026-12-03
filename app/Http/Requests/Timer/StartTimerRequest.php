<?php

namespace App\Http\Requests\Timer;

use Illuminate\Foundation\Http\FormRequest;

class StartTimerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'planned_focus_min' => ['required', 'integer', 'between:5,120'],
            'planned_break_min' => ['required', 'integer', 'between:1,30'],
            'long_break_min' => ['nullable', 'integer', 'between:1,60'],
            'cycles_target' => ['nullable', 'integer', 'between:1,8'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'subject' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'planned_focus_min.required' => 'Durasi fokus harus diisi.',
            'planned_focus_min.between' => 'Durasi fokus harus antara 5 sampai 120 menit.',
            'planned_break_min.required' => 'Durasi jeda harus diisi.',
            'planned_break_min.between' => 'Durasi jeda harus antara 1 sampai 30 menit.',
            'long_break_min.between' => 'Durasi jeda panjang harus antara 1 sampai 60 menit.',
            'cycles_target.between' => 'Jumlah siklus harus antara 1 sampai 8.',
            'subject.max' => 'Nama mata pelajaran maksimal 120 karakter.',
        ];
    }
}
