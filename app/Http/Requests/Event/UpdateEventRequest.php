<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use Closure;

class UpdateEventRequest extends StoreEventRequest
{
    protected function prepareForValidation(): void
    {
        $event = $this->route('event');

        if ($event instanceof Event && $event->isLinkedToSavings()) {
            $merged = [
                'is_shared' => true,
                'is_private' => false,
            ];

            // Kolom disabled tidak dikirim browser; isi nilai asli bila tidak dikirim,
            // tetapi biarkan nilai hasil manipulasi tetap masuk ke validator agar ditolak 422.
            if (! $this->has('title')) {
                $merged['title'] = $event->title;
            }

            if (! $this->has('date')) {
                $merged['date'] = $event->date?->format('Y-m-d');
            }

            $this->merge($merged);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = array_merge(parent::rules(), [
            'lock_version' => ['required', 'integer', 'min:0'],
        ]);

        $event = $this->route('event');
        if ($event instanceof Event && $event->isLinkedToSavings()) {
            $rules['title'][] = function (string $attribute, mixed $value, Closure $fail) use ($event): void {
                if (trim((string) $value) !== (string) $event->title) {
                    $fail('Judul agenda dari Celengan hanya bisa diubah di Celengan.');
                }
            };

            $rules['date'][] = function (string $attribute, mixed $value, Closure $fail) use ($event): void {
                $expectedDate = $event->date?->format('Y-m-d');
                if (substr(trim((string) $value), 0, 10) !== $expectedDate) {
                    $fail('Tanggal agenda dari Celengan hanya bisa diubah di Celengan.');
                }
            };
        }

        return $rules;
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
