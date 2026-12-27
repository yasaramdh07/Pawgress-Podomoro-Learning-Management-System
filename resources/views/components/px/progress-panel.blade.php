@props([
    'label' => 'Memproses berkas...',
    'value' => 0,
    'hidden' => true,
])

<div
    {{ $attributes->class(['px-progress-panel']) }}
    data-px-progress-panel
    @if ($hidden) hidden @endif
>
    <div class="d-flex align-items-center gap-3">
        <x-px.wabul mood="focus" :size="48" />

        <div class="d-flex flex-column gap-2 flex-grow-1 min-w-0">
            <x-px.progress :value="$value" :max="100" label="Progres pemrosesan berkas" data-px-progress-bar />
            <p class="px-caption m-0" role="status" aria-live="polite" data-px-progress-text>
                {{ $label }}
            </p>
        </div>

        <button
            type="button"
            class="px-btn px-btn--ghost flex-shrink-0"
            data-px-progress-cancel
        >
            Batal
        </button>
    </div>
</div>
