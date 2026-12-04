<?php

namespace App\Http\Requests\Music;

use App\Services\YouTubeUrlParser;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreMusicTrackRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
            'youtube_url' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (app(YouTubeUrlParser::class)->parse((string) $value) === null) {
                        $fail('Link harus berupa URL video atau playlist YouTube yang valid.');
                    }
                },
            ],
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
            'youtube_url.required' => 'Link YouTube harus diisi.',
            'youtube_url.max' => 'Link YouTube maksimal 500 karakter.',
        ];
    }
}
