<?php

namespace App\Http\Requests\Game;

use App\Models\GameScore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGameScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', GameScore::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxScore = GameScore::maxScoreFor((string) $this->input('game'));

        return [
            'game' => ['required', 'string', Rule::in(GameScore::ALLOWED_GAMES)],
            'score' => [
                'required',
                'integer',
                'min:' . GameScore::MIN_SCORE,
                'max:' . $maxScore,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxScore = GameScore::maxScoreFor((string) $this->input('game'));

        return [
            'game.required' => 'Nama game wajib diisi.',
            'game.in' => 'Game yang dipilih tidak dikenal.',
            'score.required' => 'Skor wajib diisi.',
            'score.integer' => 'Skor harus berupa bilangan bulat.',
            'score.min' => 'Skor minimal 0.',
            'score.max' => "Skor melebihi batas maksimal ({$maxScore}).",
        ];
    }
}
