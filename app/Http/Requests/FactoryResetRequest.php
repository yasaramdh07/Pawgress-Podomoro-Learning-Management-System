<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FactoryResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_owner;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'pin' => ['required', 'string'],
            'password' => ['required', 'string'],
            'confirmation' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pin.required' => 'Masukkan PIN factory reset.',
            'password.required' => 'Masukkan password akun owner.',
            'confirmation.required' => 'Ketik kata RESET untuk konfirmasi.',
        ];
    }
}
