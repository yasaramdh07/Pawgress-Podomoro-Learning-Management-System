@props([
    'title' => 'Selesai!',
    'summary' => '',
    'downloadLabel' => 'Unduh',
    'resetLabel' => 'Proses lagi',
    'hidden' => true,
])

<div
    {{ $attributes->class(['px-result-card']) }}
    role="status"
    aria-live="polite"
    data-px-result-card
    @if ($hidden) hidden @endif
>
    <div class="d-flex align-items-start gap-3">
        <x-px.wabul mood="excited" :size="56" :float="true" />
        <div class="d-flex flex-column gap-1 min-w-0">
            <h3 class="px-section-title m-0" data-px-result-title>{{ $title }}</h3>
            <p class="px-prose m-0" data-px-result-summary>{{ $summary }}</p>
            <span class="px-caption">Berkas hanya ada di perangkatmu.</span>
        </div>
    </div>

    {{ $slot }}

    <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" class="px-btn" data-px-result-download>
            <x-px.icon name="download" :size="16" />
            <span data-px-result-download-label>{{ $downloadLabel }}</span>
        </button>

        <button type="button" class="px-btn px-btn--lav" data-px-result-open-tab hidden>
            <span>Buka di tab baru</span>
        </button>

        <button type="button" class="px-btn px-btn--ghost" data-px-result-reset>
            <x-px.icon name="undo" :size="16" />
            <span>{{ $resetLabel }}</span>
        </button>
    </div>
</div>
