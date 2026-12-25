@php
    $idx = (string) $index;
    $itemId = $item['id'] ?? '';
    $lockVer = $item['lock_version'] ?? 0;
    $itemName = $item['name'] ?? '';
    $estVal = $item['estimated_amount'] ?? ($item['estimated'] ?? null);
    $actVal = $item['actual_amount'] ?? ($item['actual'] ?? null);

    $shares = $item['shares'] ?? [];
    $mePct = isset($shares[$me->id]) ? (int) $shares[$me->id] : null;
    $partnerPct = ($partner && isset($shares[$partner->id])) ? (int) $shares[$partner->id] : null;

    $explicitMode = $item['bearer_mode'] ?? null;
    if ($explicitMode && in_array($explicitMode, ['me', 'partner', 'even', 'custom'], true)) {
        $mode = $explicitMode;
    } elseif ($shares === []) {
        $mode = 'even';
        $mePct = $partner ? 50 : 100;
        $partnerPct = $partner ? 50 : 0;
    } elseif ($mePct === 100 && ($partnerPct === null || $partnerPct === 0)) {
        $mode = 'me';
        $partnerPct = 0;
    } elseif ($partner && $partnerPct === 100 && ($mePct === null || $mePct === 0)) {
        $mode = 'partner';
        $mePct = 0;
    } elseif ($partner && $mePct === 50 && $partnerPct === 50) {
        $mode = 'even';
    } else {
        $mode = 'custom';
        $mePct = $mePct ?? 50;
        $partnerPct = $partner ? ($partnerPct ?? 50) : 0;
    }

    $mePct = $mePct ?? ($partner ? 50 : 100);
    $partnerPct = $partner ? ($partnerPct ?? 50) : 0;
    $sharesErr = (isset($errors) && $idx !== '__INDEX__') ? $errors->first("items.{$idx}.shares") : null;
@endphp

<div class="px-item-repeater-card" data-px-item-row>
    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $itemId }}">
    <input type="hidden" name="items[{{ $idx }}][lock_version]" value="{{ $lockVer }}">
    <input type="hidden" name="items[{{ $idx }}][bearer_mode]" value="{{ $mode }}" data-px-bearer-mode>

    <div class="d-flex align-items-center justify-content-between gap-2">
        <strong class="px-label">Keperluan</strong>
        <x-px.button type="button" variant="ghost" icon="trash" data-px-remove-item aria-label="Hapus baris keperluan">
            Hapus
        </x-px.button>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <x-px.input
                name="items[{{ $idx }}][name]"
                label="Nama keperluan"
                placeholder="Contoh: Ongkos kereta"
                :value="$itemName"
                :error="(isset($errors) && $idx !== '__INDEX__') ? $errors->first('items.' . $idx . '.name') : null"
                required
            />
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <x-px.money-input
                name="items[{{ $idx }}][estimated_amount]"
                label="Perkiraan (opsional)"
                :value="$estVal"
                data-px-item-estimate
            />
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <x-px.money-input
                name="items[{{ $idx }}][actual_amount]"
                label="Aktual (opsional)"
                :value="$actVal"
                :show-compact="false"
            />
        </div>
    </div>

    <div class="d-flex flex-column gap-2">
        <span class="px-label">Penanggung</span>
        <div class="px-chips" role="group" aria-label="Pilih penanggung keperluan">
            <button
                type="button"
                class="px-chip {{ $mode === 'me' ? 'is-active' : '' }}"
                aria-pressed="{{ $mode === 'me' ? 'true' : 'false' }}"
                data-px-bearer-btn="me"
            >
                Kamu
            </button>

            @if ($partner)
                <button
                    type="button"
                    class="px-chip {{ $mode === 'partner' ? 'is-active' : '' }}"
                    aria-pressed="{{ $mode === 'partner' ? 'true' : 'false' }}"
                    data-px-bearer-btn="partner"
                >
                    {{ $partner->name }}
                </button>

                <button
                    type="button"
                    class="px-chip {{ $mode === 'even' ? 'is-active' : '' }}"
                    aria-pressed="{{ $mode === 'even' ? 'true' : 'false' }}"
                    data-px-bearer-btn="even"
                >
                    Berdua 50:50
                </button>

                <button
                    type="button"
                    class="px-chip {{ $mode === 'custom' ? 'is-active' : '' }}"
                    aria-pressed="{{ $mode === 'custom' ? 'true' : 'false' }}"
                    data-px-bearer-btn="custom"
                >
                    Atur persen
                </button>
            @endif
        </div>

        <div class="px-custom-shares" data-px-custom-shares @if ($mode !== 'custom') hidden @endif>
            <div class="px-pct-grid">
                <div class="px-field">
                    <label class="px-label" for="px-pct-me-{{ $idx }}">Kamu (%)</label>
                    <input
                        id="px-pct-me-{{ $idx }}"
                        type="number"
                        min="0"
                        max="100"
                        inputmode="numeric"
                        name="items[{{ $idx }}][shares][{{ $me->id }}]"
                        value="{{ $mePct }}"
                        class="px-input"
                        data-px-share-pct="me"
                    >
                </div>

                @if ($partner)
                    <div class="px-field">
                        <label class="px-label" for="px-pct-partner-{{ $idx }}">{{ $partner->name }} (%)</label>
                        <input
                            id="px-pct-partner-{{ $idx }}"
                            type="number"
                            min="0"
                            max="100"
                            inputmode="numeric"
                            name="items[{{ $idx }}][shares][{{ $partner->id }}]"
                            value="{{ $partnerPct }}"
                            class="px-input"
                            data-px-share-pct="partner"
                        >
                    </div>
                @endif
            </div>

            <div class="px-share-preview" aria-hidden="true">
                <span class="px-share-preview__me" data-px-share-bar-me style="width: {{ $mePct }}%;"></span>
            </div>

            <div class="px-savings-warn" data-px-warn-percent @if ($mePct + $partnerPct === 100) hidden @endif>
                <x-px.icon name="warning" :size="16" />
                <span>Jumlah persentase harus 100.</span>
            </div>
        </div>

        @if ($sharesErr)
            <div class="px-error" role="alert">
                <x-px.icon name="alert" :size="16" />
                <span>{{ $sharesErr }}</span>
            </div>
        @endif
    </div>
</div>
