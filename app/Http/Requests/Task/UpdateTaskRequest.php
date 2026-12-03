<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'status' => ['required', Rule::in(Task::STATUSES)],
            'is_private' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul tugas tidak boleh kosong.',
            'title.max' => 'Judul tugas maksimal 160 karakter.',
            'deadline.date' => 'Format deadline tidak valid.',
            'priority.required' => 'Pilih prioritas tugas.',
            'priority.in' => 'Pilih prioritas rendah, sedang, atau tinggi.',
            'status.required' => 'Pilih status tugas.',
            'status.in' => 'Status tugas tidak valid.',
        ];
    }
}
