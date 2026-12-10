<?php

namespace App\Http\Requests\Alert;

use App\Models\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlertRequest extends FormRequest
{
    protected $errorBag = 'alert';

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
            'alert_type' => ['required', 'string', Rule::in(Message::ALERT_TYPES)],
            'body' => ['required', 'string', 'max:200'],
            'task_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alert_type.required' => 'Pilih jenis alert Semangat atau Ingetin.',
            'alert_type.in' => 'Jenis alert tidak valid.',
            'body.required' => 'Teks alert tidak boleh kosong.',
            'body.max' => 'Teks alert maksimal 200 karakter.',
            'task_id.integer' => 'Pilihan tugas tidak valid.',
        ];
    }
}
