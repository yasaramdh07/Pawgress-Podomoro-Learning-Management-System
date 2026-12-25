@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => '0',
    'disabled' => false,
    'showCompact' => true,
])

@php
    $dotKey = trim(str_replace(['[', ']'], ['.', ''], (string) $name), '.');
    $inputId = $id ?: 'px-money-' . preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $name);
    $bagError = (isset($errors) && $dotKey !== '') ? $errors->first($dotKey) : null;
    $resolvedError = $error ?: $bagError;
    $hasError = filled($resolvedError);
    $hintId = $hint ? "{$inputId}-hint" : null;
    $compactId = $showCompact ? "{$inputId}-compact" : null;
    $errorId = $hasError ? "{$inputId}-error" : null;
    $describedBy = trim(implode(' ', array_filter([$compactId, $hintId, $errorId])));

    $rawOld = $dotKey !== '' ? old($dotKey, $value) : $value;
    $parsedAmount = ($rawOld !== null && $rawOld !== '') ? \App\Support\Money::parse($rawOld) : null;
    $displayValue = $parsedAmount !== null
        ? \App\Support\Money::plain($parsedAmount)
        : (is_scalar($rawOld) ? (string) $rawOld : '');
    $compactText = ($parsedAmount !== null && $parsedAmount >= 1000)
        ? '±' . \App\Support\Money::compact($parsedAmount)
        : '';
@endphp

<div class="px-field" data-px-money-field>
    @if ($label)
        <label class="px-label" for="{{ $inputId }}">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="px-caption" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="px-money-wrap {{ $hasError ? 'is-invalid' : '' }}">
        <span class="px-money-wrap__prefix" aria-hidden="true">Rp</span>
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            value="{{ $displayValue }}"
            data-px-money-input
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class(['px-input', 'px-money-wrap__input']) }}
        >
    </div>

    @if ($showCompact)
        <div id="{{ $compactId }}" class="px-hint px-money-compact" data-px-money-compact @if ($compactText === '') hidden @endif>{{ $compactText }}</div>
    @endif

    @if ($hint)
        <div id="{{ $hintId }}" class="px-hint">{{ $hint }}</div>
    @endif

    @if ($hasError)
        <div id="{{ $errorId }}" class="px-error" role="alert">
            <x-px.icon name="alert" :size="16" />
            <span>{{ $resolvedError }}</span>
        </div>
    @endif
</div>
