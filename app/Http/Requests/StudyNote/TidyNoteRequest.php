<?php

namespace App\Http\Requests\StudyNote;

use App\Services\Ai\NoteTidyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TidyNoteRequest extends FormRequest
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
            'mode' => ['required', 'string', Rule::in(NoteTidyService::MODES)],
            'content' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'Pilih mode Rapihin atau Ringkas terlebih dahulu.',
            'mode.in' => 'Mode pengolahan catatan tidak valid.',
        ];
    }
}
