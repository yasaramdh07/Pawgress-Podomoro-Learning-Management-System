<?php

namespace App\Http\Requests\StudyNote;

use App\Services\Ai\NoteTidyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplyTidyNoteRequest extends FormRequest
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
            'content' => ['required', 'string', 'max:20000'],
            'mode' => ['required', 'string', Rule::in(NoteTidyService::MODES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'content.required' => 'Hasil catatan tidak boleh kosong.',
            'content.max' => 'Isi catatan terlalu panjang.',
            'mode.in' => 'Mode pengolahan catatan tidak valid.',
        ];
    }
}
