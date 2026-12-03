@props([
    'value' => 0,
    'max' => 100,
    'variant' => 'pink',
    'label' => 'Progres',
])

@php
    $maxVal = max(1, (float) $max);
    $pct = max(0, min(100, round(((float) $value / $maxVal) * 100, 2)));
    $variantClass = match ($variant) {
        'mint' => 'px-progress--mint',
        'gold' => 'px-progress--gold',
        default => '',
    };
@endphp

<div
    {{ $attributes->class(['px-progress', $variantClass])->merge([
        'role' => 'progressbar',
        'aria-label' => $label,
        'aria-valuemin' => '0',
        'aria-valuemax' => (string) $max,
        'aria-valuenow' => (string) $value,
    ]) }}
>
    <i style="--value: {{ $pct }}%;"></i>
</div>
