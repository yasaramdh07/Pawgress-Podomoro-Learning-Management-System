<?php

namespace App\Http\Requests\Savings;

use App\Models\SavingsContribution;
use App\Rules\Rupiah;
use App\Services\Savings\SavingsWorkspace;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSavingsContributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $contribution = $this->route('contribution');

        return $contribution instanceof SavingsContribution
            ? $user->can('update', $contribution)
            : $user->can('create', SavingsContribution::class);
    }

    protected function prepareForValidation(): void
    {
        $isUpdate = $this->route('contribution') instanceof SavingsContribution;

        if (! $isUpdate) {
            $rawDate = $this->input('contributed_on');
            if ($rawDate === null || trim((string) $rawDate) === '') {
                $this->merge(['contributed_on' => jkt_today()->format('Y-m-d')]);
            }

            $rawUser = $this->input('user_id');
            if ($rawUser === null || trim((string) $rawUser) === '') {
                $this->merge(['user_id' => $this->user()?->getKey()]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workspaceIds = app(SavingsWorkspace::class)->userIds();
        $maxDate = jkt_today()->addYear()->format('Y-m-d');

        return [
            'user_id' => ['required', 'integer', Rule::in($workspaceIds)],
            'amount' => ['required', new Rupiah(min: 1)],
            'contributed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $maxDate],
            'note' => ['nullable', 'string', 'max:500'],
            'lock_version' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih penyetor.',
            'user_id.in' => 'Penyetor tidak valid.',
            'amount.required' => 'Jumlah setoran wajib diisi.',
            'contributed_on.required' => 'Tanggal setoran wajib diisi.',
            'contributed_on.date_format' => 'Tanggal setoran tidak valid.',
            'contributed_on.before_or_equal' => 'Tanggal setoran tidak boleh lebih dari 1 tahun ke depan.',
            'note.max' => 'Catatan setoran maksimal 500 karakter.',
        ];
    }

    /**
     * @return array{user_id: int, amount: int, contributed_on: string, note: ?string, lock_version: int}
     */
    public function parsedPayload(): array
    {
        $validated = $this->validated();

        return [
            'user_id' => (int) $validated['user_id'],
            'amount' => (int) Money::parse($validated['amount']),
            'contributed_on' => (string) $validated['contributed_on'],
            'note' => isset($validated['note']) ? trim((string) $validated['note']) : null,
            'lock_version' => isset($validated['lock_version']) ? (int) $validated['lock_version'] : 0,
        ];
    }
}
