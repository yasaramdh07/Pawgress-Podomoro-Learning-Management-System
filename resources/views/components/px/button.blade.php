@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'disabled' => false,
])

@php
    $variantClass = match ($variant) {
        'lav' => 'px-btn--lav',
        'mint' => 'px-btn--mint',
        'danger' => 'px-btn--danger',
        'ghost' => 'px-btn--ghost',
        default => '',
    };
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->class(['px-btn', $variantClass, 'is-disabled' => $disabled]) }}
        @if ($disabled) aria-disabled="true" tabindex="-1" @endif
    >
        @if ($icon)
            <x-px.icon :name="$icon" :size="16" />
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->class(['px-btn', $variantClass])->merge(['disabled' => $disabled]) }}
    >
        @if ($icon)
            <x-px.icon :name="$icon" :size="16" />
        @endif
        <span>{{ $slot }}</span>
    </button>
@endif
