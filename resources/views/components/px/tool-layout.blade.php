@props([
    'title',
    'toolSlug',
    'entryScript' => null,
    'primaryLabel' => 'Proses',
    'primaryIcon' => 'check',
    'comingSoon' => false,
    'hideStepTwo' => false,
    'privacyExtra' => null,
])

@php
    $resolvedEntry = $entryScript ?: "assets/js/tools/entries/{$toolSlug}.entry.js";
    $entryUrl = asset($resolvedEntry) . '?v=' . (is_file(public_path($resolvedEntry)) ? filemtime(public_path($resolvedEntry)) : '0');
@endphp

<x-layouts.app :title="$title">
    <div class="d-flex flex-column gap-4" data-px-tool-page="{{ $toolSlug }}">
        {{-- Header halaman alat + Wabul kecil + catatan privasi --}}
        <div class="d-flex flex-column gap-2">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <x-px.button :href="route('tools.index')" variant="ghost">
                    &lt; Alat
                </x-px.button>

                <div class="d-flex align-items-center gap-2">
                    @if ($comingSoon)
                        <x-px.badge variant="private" icon="clock">Segera</x-px.badge>
                    @endif
                    <x-px.wabul mood="happy" :size="40" data-px-tool-wabul />
                </div>
            </div>

            <x-px.privacy-note :extra="$privacyExtra" />
        </div>

        @if ($comingSoon)
            <x-px.card :title="$title">
                <div class="px-empty py-4">
                    <x-px.wabul mood="happy" :size="96" :float="true" />
                    <div class="d-flex flex-column gap-2 align-items-center">
                        <x-px.badge variant="info" icon="wrench">Segera hadir</x-px.badge>
                        <p class="px-prose m-0">
                            Alat <strong>{{ $title }}</strong> sedang disiapkan Wabul untuk tahap berikutnya.
                            Saat rilis, seluruh berkas tetap diproses langsung di perangkatmu tanpa unggahan ke server.
                        </p>
                    </div>
                    <x-px.button :href="route('tools.index')" variant="lav" icon="wrench">
                        Kembali ke daftar Alat
                    </x-px.button>
                </div>
            </x-px.card>
        @else
            <div class="px-tool-alert" role="alert" data-px-tool-error hidden>
                <x-px.wabul mood="sad" :size="40" />
                <div class="d-flex flex-column min-w-0 flex-grow-1">
                    <strong class="px-prose" data-px-tool-error-text></strong>
                </div>
            </div>

            {{-- Bagian 1: Pilih berkas --}}
            <x-px.card title="1. Pilih berkas" data-px-tool-step="1">
                {{ $stepOne ?? $slot }}
            </x-px.card>

            {{-- Bagian 2: Atur opsi (redup sampai berkas dipilih) --}}
            @if (! $hideStepTwo)
                <x-px.card title="2. Atur" class="px-tool-step--disabled" data-px-tool-step="2">
                    <fieldset class="px-tool-fieldset" data-px-tool-options disabled>
                        {{ $stepTwo ?? '' }}
                    </fieldset>
                </x-px.card>
            @endif

            {{-- Bagian 3: Progres & Hasil --}}
            <x-px.card :title="$hideStepTwo ? '2. Hasil' : '3. Hasil'" class="px-tool-step--disabled" data-px-tool-step="3">
                @isset($stepThree)
                    {{ $stepThree }}
                @else
                    <div class="d-flex flex-column gap-3">
                        <x-px.progress-panel :hidden="true" />
                        <x-px.result-card :hidden="true">
                            {{ $resultExtra ?? '' }}
                        </x-px.result-card>
                        <p class="px-caption m-0" data-px-tool-result-placeholder>
                            Hasil akan muncul di sini setelah diproses.
                        </p>
                    </div>
                @endisset
            </x-px.card>

            {{-- Daerah pengumuman urutan berkas untuk pembaca layar --}}
            <div class="visually-hidden" aria-live="polite" data-px-tool-live></div>

            {{-- Bilah aksi bawah mengikuti tumpukan elemen bawah --}}
            <div class="px-savings-action-bar" data-px-bottom-bar>
                <div class="px-savings-action-bar__inner">
                    @isset($bottomBar)
                        {{ $bottomBar }}
                    @else
                        <x-px.button
                            type="button"
                            :icon="$primaryIcon"
                            class="w-100"
                            data-px-tool-submit
                            disabled
                        >
                            {{ $primaryLabel }}
                        </x-px.button>
                    @endisset
                </div>
            </div>
        @endif
    </div>

    <script src="{{ $entryUrl }}"></script>
</x-layouts.app>
