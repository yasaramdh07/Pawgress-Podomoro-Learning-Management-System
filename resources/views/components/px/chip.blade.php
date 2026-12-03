@props([
    'active' => false,
    'href' => null,
    'icon' => null,
])

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->class(['px-chip', 'is-active' => $active]) }}
        @if ($active) aria-current="page" @endif
    >
        @if ($icon)
            <x-px.icon :name="$icon" :size="16" />
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button
        type="button"
        {{ $attributes->class(['px-chip', 'is-active' => $active])->merge(['aria-pressed' => $active ? 'true' : 'false']) }}
    >
        @if ($icon)
            <x-px.icon :name="$icon" :size="16" />
        @endif
        <span>{{ $slot }}</span>
    </button>
@endif
