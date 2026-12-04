<?php

namespace App\Http\Requests\Music;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMusicTrackRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul musik harus diisi.',
            'title.max' => 'Judul musik maksimal 120 karakter.',
        ];
    }
}
