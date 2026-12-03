@props([
    'variant' => 'private',
    'icon' => null,
])

@php
    $variantClass = match ($variant) {
        'done' => 'px-badge--done',
        'urgent' => 'px-badge--urgent',
        'new' => 'px-badge--new',
        'info' => 'px-badge--info',
        default => 'px-badge--private',
    };

    $resolvedIcon = $icon ?? match ($variant) {
        'done' => 'check',
        'urgent' => 'alert',
        'new' => 'star',
        'info' => 'paw',
        default => 'lock',
    };
@endphp

<span {{ $attributes->class(['px-badge', $variantClass]) }}>
    <x-px.icon :name="$resolvedIcon" :size="16" />
    <span>{{ $slot }}</span>
</span>
