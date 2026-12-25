<?php

namespace App\Http\Requests\Savings;

use App\Models\SavingsGoal;
use App\Rules\Rupiah;
use App\Services\Savings\SavingsWorkspace;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSavingsGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $goal = $this->route('goal');

        return $goal instanceof SavingsGoal
            ? $user->can('update', $goal)
            : $user->can('create', SavingsGoal::class);
    }

    protected function prepareForValidation(): void
    {
        $workspace = app(SavingsWorkspace::class);
        $user = $this->user();
        $partner = $user ? $workspace->partnerOf($user) : null;

        $rawItems = $this->input('items');
        $normalizedItems = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $name = trim((string) ($row['name'] ?? ''));
                $estRaw = trim((string) ($row['estimated_amount'] ?? ''));
                $actRaw = trim((string) ($row['actual_amount'] ?? ''));
                $idRaw = trim((string) ($row['id'] ?? ''));

                // Abaikan baris repeater kosong yang belum diisi sama sekali
                if ($name === '' && $estRaw === '' && $actRaw === '' && $idRaw === '') {
                    continue;
                }

                $normalizedItems[] = [
                    'id' => $idRaw !== '' ? (int) $idRaw : null,
                    'lock_version' => isset($row['lock_version']) && $row['lock_version'] !== '' ? (int) $row['lock_version'] : 0,
                    'name' => $name,
                    'estimated_amount' => $row['estimated_amount'] ?? null,
                    'actual_amount' => $row['actual_amount'] ?? null,
                    'bearer_mode' => $row['bearer_mode'] ?? null,
                    'shares' => $this->resolveItemShares($row, $user?->getKey(), $partner?->getKey()),
                ];
            }
        }

        $this->merge([
            'items' => $normalizedItems,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workspaceIds = app(SavingsWorkspace::class)->userIds();

        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', Rule::in(array_keys(SavingsGoal::CATEGORIES))],
            'note' => ['nullable', 'string', 'max:2000'],
            'activity_date' => ['nullable', 'date_format:Y-m-d'],
            'deadline' => ['nullable', 'date_format:Y-m-d'],
            'manual_target_amount' => ['nullable', new Rupiah(min: 1)],
            'lock_version' => ['nullable', 'integer', 'min:0'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.lock_version' => ['nullable', 'integer', 'min:0'],
            'items.*.name' => ['required', 'string', 'max:160'],
            'items.*.estimated_amount' => ['nullable', new Rupiah(min: 0)],
            'items.*.actual_amount' => ['nullable', new Rupiah(min: 0)],
            'items.*.shares' => [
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
            'title.required' => 'Judul target wajib diisi.',
            'title.max' => 'Judul target maksimal 160 karakter.',
            'category.required' => 'Pilih kategori target.',
            'category.in' => 'Kategori target tidak valid.',
            'note.max' => 'Catatan maksimal 2.000 karakter.',
            'activity_date.date_format' => 'Tanggal kegiatan tidak valid.',
            'deadline.date_format' => 'Tanggal deadline tidak valid.',
            'items.*.name.required' => 'Nama keperluan wajib diisi.',
            'items.*.name.max' => 'Nama keperluan maksimal 160 karakter.',
            'items.*.shares.required' => 'Jumlah persentase harus 100.',
        ];
    }

    /**
     * Kembalikan payload bersih siap pakai untuk SavingsGoalService.
     *
     * @return array{goal: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public function parsedPayload(): array
    {
        $validated = $this->validated();

        $manualRaw = $validated['manual_target_amount'] ?? null;
        $manualParsed = ($manualRaw === null || trim((string) $manualRaw) === '')
            ? null
            : Money::parse($manualRaw);

        $items = [];
        foreach (($validated['items'] ?? []) as $item) {
            $estRaw = $item['estimated_amount'] ?? null;
            $actRaw = $item['actual_amount'] ?? null;

            $estParsed = ($estRaw === null || trim((string) $estRaw) === '') ? null : Money::parse($estRaw);
            $actParsed = ($actRaw === null || trim((string) $actRaw) === '') ? null : Money::parse($actRaw);

            $shares = [];
            foreach (($item['shares'] ?? []) as $uid => $pct) {
                if ((int) $pct > 0) {
                    $shares[(int) $uid] = (int) $pct;
                }
            }
            ksort($shares);

            $items[] = [
                'id' => $item['id'] ?? null,
                'lock_version' => (int) ($item['lock_version'] ?? 0),
                'name' => trim((string) $item['name']),
                'estimated_amount' => ($estParsed !== null && $estParsed > 0) ? $estParsed : null,
                'actual_amount' => ($actParsed !== null && $actParsed >= 0 && trim((string) $actRaw) !== '') ? $actParsed : null,
                'shares' => $shares,
            ];
        }

        return [
            'goal' => [
                'title' => trim((string) $validated['title']),
                'category' => (string) $validated['category'],
                'note' => $validated['note'] ?? null,
                'activity_date' => $validated['activity_date'] ?? null,
                'deadline' => $validated['deadline'] ?? null,
                'manual_target_amount' => $manualParsed,
                'lock_version' => isset($validated['lock_version']) ? (int) $validated['lock_version'] : 0,
            ],
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, mixed>
     */
    private function resolveItemShares(array $row, ?int $meId, ?int $partnerId): array
    {
        $mode = isset($row['bearer_mode']) ? (string) $row['bearer_mode'] : '';

        if ($mode === 'me' && $meId !== null) {
            return [$meId => 100];
        }

        if ($mode === 'partner' && $partnerId !== null) {
            return [$partnerId => 100];
        }

        if ($mode === 'even' && $meId !== null) {
            return $partnerId !== null
                ? [$meId => 50, $partnerId => 50]
                : [$meId => 100];
        }

        if (isset($row['shares']) && is_array($row['shares']) && $row['shares'] !== []) {
            $mapped = [];
            foreach ($row['shares'] as $uid => $pct) {
                if ($pct === null || $pct === '') {
                    continue;
                }
                $mapped[(int) $uid] = $pct;
            }

            return $mapped;
        }

        // Default bawaan bila tidak dikirim mode maupun shares: Berdua 50:50
        if ($mode === '' && $meId !== null) {
            return $partnerId !== null
                ? [$meId => 50, $partnerId => 50]
                : [$meId => 100];
        }

        return [];
    }
}
