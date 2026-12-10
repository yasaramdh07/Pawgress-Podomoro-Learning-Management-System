<?php

namespace App\Http\Requests\Event;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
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
            'date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => [
                'nullable',
                'date_format:H:i',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $start = $this->input('start_time');
                    if ($start === null || $start === '') {
                        $fail('Isi jam mulai terlebih dahulu.');
                        return;
                    }

                    if ((string) $value <= (string) $start) {
                        $fail('Jam selesai harus setelah jam mulai.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_private' => ['nullable', 'boolean'],
            'is_shared' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul agenda tidak boleh kosong.',
            'title.max' => 'Judul agenda maksimal 160 karakter.',
            'date.required' => 'Tanggal agenda harus diisi.',
            'date.date' => 'Format tanggal agenda tidak valid.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
        ];
    }
}
