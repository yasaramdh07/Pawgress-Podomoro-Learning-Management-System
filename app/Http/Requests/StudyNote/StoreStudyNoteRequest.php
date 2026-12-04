<?php

namespace App\Http\Requests\StudyNote;

use App\Services\SubjectService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudyNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('subject')) {
            $this->merge([
                'subject' => app(SubjectService::class)->normalize((string) $this->input('subject')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'session_id' => [
                'nullable',
                'integer',
                Rule::exists('focus_sessions', 'id')->where('user_id', $this->user()?->id),
            ],
            'subject' => ['required', 'string', 'max:60'],
            'material' => ['required', 'string', 'max:160'],
            'progress_percent' => ['required', 'integer', 'between:0,100'],
            'content' => ['required', 'string', 'max:20000'],
            'is_private' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'session_id.exists' => 'Sesi fokus tidak ditemukan.',
            'subject.required' => 'Mata pelajaran atau topik harus diisi.',
            'subject.max' => 'Mata pelajaran maksimal 60 karakter.',
            'material.required' => 'Judul materi harus diisi.',
            'material.max' => 'Materi maksimal 160 karakter.',
            'progress_percent.required' => 'Progres materi harus diisi.',
            'progress_percent.integer' => 'Progres harus berupa angka bulat.',
            'progress_percent.between' => 'Progres harus antara 0 sampai 100%.',
            'content.required' => 'Isi catatan tidak boleh kosong.',
            'content.max' => 'Isi catatan terlalu panjang.',
        ];
    }
}
