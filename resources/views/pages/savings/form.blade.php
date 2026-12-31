@php
    $isEdit = $goal !== null;
    $pageTitle = $isEdit ? 'Ubah Target Celengan' : 'Target Celengan Baru';
    $selectedCategory = old('category', $goal?->category ?? \App\Models\SavingsGoal::CATEGORY_TRIP);
    if (! array_key_exists((string) $selectedCategory, \App\Models\SavingsGoal::CATEGORIES)) {
        $selectedCategory = \App\Models\SavingsGoal::CATEGORY_OTHER;
    }

    $activityDateVal = old('activity_date', $goal?->activity_date?->format('Y-m-d') ?? '');
    $deadlineVal = old('deadline', $goal?->deadline?->format('Y-m-d') ?? '');
    $todayWibStr = jkt_today()->format('Y-m-d');

    $oldItems = old('items');
    if (is_array($oldItems)) {
        $repeaterItems = array_values($oldItems);
    } elseif ($isEdit && $summary) {
        $repeaterItems = $summary['items'];
    } else {
        $repeaterItems = [];
    }

    $initialTarget = $summary['target'] ?? 0;
    $initialMeObl = $summary['per_person'][$me->id]['obligation'] ?? 0;
    $initialPartnerObl = ($partner && isset($summary['per_person'][$partner->id]))
        ? $summary['per_person'][$partner->id]['obligation']
        : 0;
    $manualIgnored = (bool) ($summary['manual_ignored'] ?? false);

    $assetV = fn (string $path) => asset($path) . '?v=' . (is_file(public_path($path)) ? filemtime(public_path($path)) : '0');
@endphp

<x-layouts.app :title="$pageTitle">
    <div class="d-flex flex-column gap-4">
        <div class="px-actions-split">
            <x-px.button :href="$isEdit ? route('savings.show', $goal) : route('savings.index')" variant="ghost" icon="arrow-left">
                Kembali
            </x-px.button>
        </div>

        @if (! empty($versionConflict))
            <div class="px-version-conflict-banner" role="alert">
                <div class="d-flex align-items-start gap-2 flex-grow-1 min-w-0">
                    <x-px.icon name="warning" :size="16" style="color: var(--coral);" />
                    <div>
                        <strong>Konflik perubahan</strong>
                        <p class="m-0">{{ $conflictMessage ?? 'Data ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.' }}</p>
                    </div>
                </div>
                @if ($isEdit)
                    <x-px.button :href="route('savings.edit', $goal)" variant="lav">
                        Muat ulang
                    </x-px.button>
                @endif
            </div>
        @endif

        <x-px.card :title="$pageTitle">
            <form
                method="POST"
                action="{{ $isEdit ? route('savings.update', $goal) : route('savings.store') }}"
                class="d-flex flex-column gap-4"
                data-px-savings-form
                data-me-id="{{ $me->id }}"
                data-partner-id="{{ $partner?->id ?? 0 }}"
                data-today-wib="{{ $todayWibStr }}"
            >
                @csrf
                @if ($isEdit)
                    @method('PATCH')
                    <input type="hidden" name="lock_version" value="{{ $goal->lock_version }}">
                @endif

                <x-px.input
                    name="title"
                    label="Judul target"
                    placeholder="Contoh: Ke Perpusnas Jakarta"
                    :value="$goal?->title"
                    required
                />

                <div class="px-field">
                    <span class="px-label">Kategori</span>
                    <input type="hidden" name="category" value="{{ $selectedCategory }}" data-px-category-input>
                    <div class="px-chips" role="group" aria-label="Kategori celengan">
                        @foreach (\App\Models\SavingsGoal::CATEGORIES as $catKey => $catLabel)
                            <button
                                type="button"
                                class="px-chip {{ $selectedCategory === $catKey ? 'is-active' : '' }}"
                                aria-pressed="{{ $selectedCategory === $catKey ? 'true' : 'false' }}"
                                data-px-category-chip="{{ $catKey }}"
                            >
                                <x-px.icon :name="\App\Models\SavingsGoal::CATEGORY_ICONS[$catKey]" :size="16" />
                                <span>{{ $catLabel }}</span>
                            </button>
                        @endforeach
                    </div>
                    @error('category')
                        <div class="px-error" role="alert">
                            <x-px.icon name="alert" :size="16" />
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <x-px.textarea
                    name="note"
                    label="Catatan (opsional)"
                    placeholder="Rencana singkat atau detail tujuan..."
                    :value="$goal?->note"
                    rows="2"
                />

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <x-px.input
                            name="activity_date"
                            type="date"
                            label="Tanggal kegiatan (opsional)"
                            :value="$activityDateVal"
                            hint="Otomatis jadi agenda berdua"
                            data-px-activity-date
                        />
                    </div>

                    <div class="col-12 col-md-6 d-flex flex-column gap-1">
                        <x-px.input
                            name="deadline"
                            type="date"
                            label="Deadline menabung (opsional)"
                            :value="$deadlineVal"
                            data-px-deadline
                        />
                        <div>
                            <button
                                type="button"
                                class="px-chip"
                                data-px-copy-activity-date
                                @if (! $activityDateVal || $activityDateVal === $deadlineVal) hidden @endif
                            >
                                <x-px.icon name="calendar-plus" :size="16" />
                                <span>Samakan dengan tanggal kegiatan</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    class="px-savings-warn"
                    role="status"
                    data-px-warn-deadline-after
                    @if (! ($activityDateVal && $deadlineVal && $deadlineVal > $activityDateVal)) hidden @endif
                >
                    <x-px.icon name="warning" :size="16" />
                    <span>Deadline setelah tanggal kegiatan. Yakin?</span>
                </div>

                <div
                    class="px-savings-warn"
                    role="status"
                    data-px-warn-activity-past
                    @if (! ($activityDateVal && $activityDateVal < $todayWibStr)) hidden @endif
                >
                    <x-px.icon name="warning" :size="16" />
                    <span>Tanggal kegiatan sudah lewat.</span>
                </div>

                <div class="{{ $manualIgnored ? 'px-field--dimmed' : '' }}" data-px-manual-target-wrap>
                    <x-px.money-input
                        name="manual_target_amount"
                        label="Nominal target manual (opsional)"
                        :value="$goal?->manual_target_amount"
                        hint="Dipakai dan dibagi 50:50 bila belum ada keperluan berbudget."
                    />
                    <p class="px-hint m-0 mt-1" style="color: var(--gold);" data-px-manual-ignored-note @if (! $manualIgnored) hidden @endif>
                        Diabaikan karena sudah ada keperluan berbudget.
                    </p>
                </div>

                <div class="d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 class="px-section-title m-0">Keperluan</h2>
                            <p class="px-hint m-0">Boleh menyusul atau dikosongkan dulu perkiraannya.</p>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-3" data-px-items-list>
                        @foreach ($repeaterItems as $itemIdx => $repeaterItem)
                            @include('pages.savings._item_row', [
                                'index' => $itemIdx,
                                'item' => $repeaterItem,
                                'me' => $me,
                                'partner' => $partner,
                            ])
                        @endforeach
                    </div>

                    <div>
                        <x-px.button type="button" variant="lav" icon="plus" data-px-add-item>
                            Tambah keperluan
                        </x-px.button>
                    </div>
                </div>

                <div class="px-form-sticky-bar d-flex flex-column gap-3">
                    <div class="px-savings-summary-bar" aria-live="polite">
                        <div>
                            <span class="px-caption">Total target:</span>
                            <span class="px-money px-money--sm"><span class="px-money__rp">Rp</span><span data-px-sum-total>{{ \App\Support\Money::plain((int) $initialTarget) }}</span></span>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span>
                                <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                                <span class="px-caption">Kamu:</span>
                                <span class="px-money px-money--sm"><span class="px-money__rp">Rp</span><span data-px-sum-me>{{ \App\Support\Money::plain((int) $initialMeObl) }}</span></span>
                            </span>

                            @if ($partner)
                                <span>
                                    <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                    <span class="px-caption">{{ $partner->name }}:</span>
                                    <span class="px-money px-money--sm"><span class="px-money__rp">Rp</span><span data-px-sum-partner>{{ \App\Support\Money::plain((int) $initialPartnerObl) }}</span></span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="px-actions-split">
                        <x-px.button type="submit" icon="check">
                            {{ $isEdit ? 'Simpan perubahan' : 'Simpan target' }}
                        </x-px.button>
                        <x-px.button :href="$isEdit ? route('savings.show', $goal) : route('savings.index')" variant="ghost">
                            Batal
                        </x-px.button>
                    </div>
                </div>
            </form>
        </x-px.card>
    </div>

    <template id="px-savings-item-template">
        @include('pages.savings._item_row', [
            'index' => '__INDEX__',
            'item' => [],
            'me' => $me,
            'partner' => $partner,
        ])
    </template>

    <script src="{{ $assetV('assets/js/savings-form.js') }}"></script>
</x-layouts.app>
