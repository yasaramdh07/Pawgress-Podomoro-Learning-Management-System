<?php

namespace App\Http\Requests\Event;

class UpdateEventRequest extends StoreEventRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'lock_version' => ['required', 'integer', 'min:0'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'lock_version.required' => 'Versi agenda tidak valid. Muat ulang halaman lalu coba lagi.',
            'lock_version.integer' => 'Versi agenda tidak valid. Muat ulang halaman lalu coba lagi.',
        ]);
    }
}
