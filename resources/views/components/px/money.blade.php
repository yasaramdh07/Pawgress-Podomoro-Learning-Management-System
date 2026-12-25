@props([
    'amount' => 0,
    'size' => null,
    'prefix' => null,
])

@php
    $sizeClass = match ($size) {
        'lg' => 'px-money--lg',
        'sm' => 'px-money--sm',
        default => '',
    };
    $formattedDigits = \App\Support\Money::plain((int) ($amount ?? 0));
@endphp

<span {{ $attributes->class(['px-money', $sizeClass]) }}>@if ($prefix)<span>{{ $prefix }}</span>@endif<span class="px-money__rp">Rp</span>{{ $formattedDigits }}</span>
