@props([
    'name' => 'dokumen.pdf',
    'meta' => '0 KB',
    'thumbUrl' => null,
    'sortable' => true,
])

<div {{ $attributes->class(['px-file-row']) }} data-px-file-row>
    <div class="px-file-row__lead">
        @if ($sortable)
            <span class="px-file-row__grip" aria-hidden="true" title="Seret untuk mengurutkan">::</span>
        @endif

        <div class="px-file-row__thumb" data-px-file-thumb>
            @if ($thumbUrl)
                <img src="{{ $thumbUrl }}" alt="" width="48" height="48">
            @else
                <x-px.icon name="file-pdf" :size="24" />
            @endif
        </div>

        <div class="px-file-row__info">
            <strong class="px-file-row__name" title="{{ $name }}" data-px-file-name>{{ $name }}</strong>
            <span class="px-caption" data-px-file-meta>{{ $meta }}</span>
        </div>
    </div>

    <div class="px-file-row__controls">
        @if ($sortable)
            <button
                type="button"
                class="px-file-row__btn"
                data-px-file-up
                aria-label="Naikkan {{ $name }}"
            >
                <x-px.icon name="arrow-up" :size="16" />
            </button>

            <button
                type="button"
                class="px-file-row__btn"
                data-px-file-down
                aria-label="Turunkan {{ $name }}"
            >
                <x-px.icon name="arrow-down" :size="16" />
            </button>
        @endif

        <button
            type="button"
            class="px-file-row__btn px-file-row__btn--danger"
            data-px-file-remove
            aria-label="Hapus {{ $name }}"
        >
            <x-px.icon name="trash" :size="16" />
        </button>
    </div>
</div>
