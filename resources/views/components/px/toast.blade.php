@props([
    'variant' => 'success',
    'icon' => null,
    'duration' => 4000,
    'undoUrl' => null,
    'undoLabel' => 'Batalkan',
])

@php
    $variantClass = match ($variant) {
        'danger' => 'px-toast--danger',
        'info' => 'px-toast--info',
        default => '',
    };

    $resolvedIcon = $icon ?? match ($variant) {
        'danger' => 'alert',
        'info' => 'star',
        default => 'check',
    };
@endphp

<div
    {{ $attributes->class(['px-toast', $variantClass])->merge([
        'role' => 'status',
        'aria-live' => 'polite',
        'data-px-toast' => '',
        'data-px-duration' => (string) (int) $duration,
    ]) }}
>
    <span class="px-toast__icon">
        <x-px.icon :name="$resolvedIcon" :size="16" />
    </span>

    <span class="px-toast__text">{{ $slot }}</span>

    @if ($undoUrl)
        <form method="POST" action="{{ $undoUrl }}" class="d-inline flex-shrink-0">
            @csrf
            <button type="submit" class="px-btn px-btn--lav px-toast__action">
                {{ $undoLabel }}
            </button>
        </form>
    @endif

    <button
        type="button"
        class="px-toast__close"
        data-px-toast-close
        aria-label="Tutup pemberitahuan"
    >
        <x-px.icon name="close" :size="16" />
    </button>
</div>
