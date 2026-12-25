@props([
    'id',
    'title',
    'open' => false,
    'sheetMobile' => false,
])

@php
    $titleId = "{$id}-title";
@endphp

<div
    id="{{ $id }}"
    class="px-modal-backdrop {{ $sheetMobile ? 'px-modal-backdrop--sheet-mobile' : '' }}"
    data-px-modal-backdrop
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $titleId }}"
    @if (! $open) hidden @endif
>
    <div
        class="px-modal {{ $sheetMobile ? 'px-modal--sheet-mobile' : '' }}"
        data-px-draggable="modal"
        data-px-drag-handle=".px-modal__head"
    >
        <header class="px-modal__head">
            <span id="{{ $titleId }}">{{ $title }}</span>
            <button
                type="button"
                class="px-btn px-btn--ghost"
                style="min-width: 44px; min-height: 44px; padding: var(--s1) var(--s2);"
                data-px-modal-close
                aria-label="Tutup modal"
            >
                <x-px.icon name="close" :size="16" />
            </button>
        </header>

        <div class="px-modal__body">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="px-modal__foot">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
