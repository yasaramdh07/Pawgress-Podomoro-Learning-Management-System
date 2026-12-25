<?php

namespace App\Http\Requests\Savings;

use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Rules\Rupiah;
use App\Services\Savings\SavingsWorkspace;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SaveSavingsItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $item = $this->route('item');

        return $item instanceof SavingsItem
            ? $user->can('update', $item)
            : $user->can('create', SavingsGoal::class);
    }

    protected function prepareForValidation(): void
    {
        $workspace = app(SavingsWorkspace::class);
        $user = $this->user();
        $partner = $user ? $workspace->partnerOf($user) : null;

        $mode = (string) $this->input('bearer_mode', '');
        $meId = $user?->getKey();
        $partnerId = $partner?->getKey();

        if ($mode === 'me' && $meId !== null) {
            $this->merge(['shares' => [$meId => 100]]);
        } elseif ($mode === 'partner' && $partnerId !== null) {
            $this->merge(['shares' => [$partnerId => 100]]);
        } elseif ($mode === 'even' && $meId !== null) {
            $this->merge(['shares' => $partnerId !== null ? [$meId => 50, $partnerId => 50] : [$meId => 100]]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workspaceIds = app(SavingsWorkspace::class)->userIds();

        return [
            'name' => ['required', 'string', 'max:160'],
            'estimated_amount' => ['nullable', new Rupiah(min: 0)],
            'actual_amount' => ['nullable', new Rupiah(min: 0)],
            'lock_version' => ['nullable', 'integer', 'min:0'],
            'shares' => [
                'required',
                'array',
                function (string $attribute, mixed $value, Closure $fail) use ($workspaceIds): void {
                    if (! is_array($value) || $value === []) {
                        $fail('Jumlah persentase harus 100.');

                        return;
                    }

                    $sum = 0;
                    foreach ($value as $userId => $percent) {
                        if (! in_array((int) $userId, $workspaceIds, true)) {
                            $fail('Penanggung keperluan tidak valid.');

                            return;
                        }

                        if (filter_var($percent, FILTER_VALIDATE_INT) === false) {
                            $fail('Persentase penanggung harus bilangan bulat.');

                            return;
                        }

                        $intPct = (int) $percent;
                        if ($intPct < 0 || $intPct > 100) {
                            $fail('Persentase harus di antara 0 dan 100.');

                            return;
                        }

                        $sum += $intPct;
                    }

                    if ($sum !== 100) {
                        $fail('Jumlah persentase harus 100.');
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
            'name.required' => 'Nama keperluan wajib diisi.',
            'name.max' => 'Nama keperluan maksimal 160 karakter.',
            'shares.required' => 'Jumlah persentase harus 100.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function parsedPayload(): array
    {
        $validated = $this->validated();

        $estRaw = $validated['estimated_amount'] ?? null;
        $actRaw = $validated['actual_amount'] ?? null;
        $estParsed = ($estRaw === null || trim((string) $estRaw) === '') ? null : Money::parse($estRaw);
        $actParsed = ($actRaw === null || trim((string) $actRaw) === '') ? null : Money::parse($actRaw);

        $shares = [];
        foreach (($validated['shares'] ?? []) as $uid => $pct) {
            if ((int) $pct > 0) {
                $shares[(int) $uid] = (int) $pct;
            }
        }
        ksort($shares);

        return [
            'name' => trim((string) $validated['name']),
            'estimated_amount' => ($estParsed !== null && $estParsed > 0) ? $estParsed : null,
            'actual_amount' => ($actParsed !== null && $actParsed >= 0 && trim((string) $actRaw) !== '') ? $actParsed : null,
            'lock_version' => isset($validated['lock_version']) ? (int) $validated['lock_version'] : 0,
            'shares' => $shares,
        ];
    }
}
