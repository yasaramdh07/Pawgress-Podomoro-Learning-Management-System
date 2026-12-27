@props([
    'id' => 'px-quality-slider',
    'name' => 'quality',
    'label' => 'Kualitas',
    'min' => 10,
    'max' => 100,
    'step' => 5,
    'value' => 80,
    'valuePrefix' => '',
    'valueSuffix' => '%',
    'minLabel' => 'Lebih kecil',
    'maxLabel' => 'Lebih tajam',
])

<div
    {{ $attributes->class(['px-slider-field']) }}
    data-px-slider
    data-px-slider-prefix="{{ $valuePrefix }}"
    data-px-slider-suffix="{{ $valueSuffix }}"
>
    <div class="d-flex align-items-baseline justify-content-between gap-2">
        <label class="px-label" for="{{ $id }}">{{ $label }}</label>
        <strong class="px-slider-field__val" data-px-slider-value>{{ $valuePrefix }}{{ $value }}{{ $valueSuffix }}</strong>
    </div>

    <div class="px-slider-touch">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="range"
            min="{{ $min }}"
            max="{{ $max }}"
            step="{{ $step }}"
            value="{{ $value }}"
            class="px-slider"
            data-px-slider-input
        >
    </div>

    <div class="d-flex align-items-center justify-content-between gap-2 px-caption">
        <span>{{ $minLabel }}</span>
        <span>{{ $maxLabel }}</span>
    </div>
</div>
