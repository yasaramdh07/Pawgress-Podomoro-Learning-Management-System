@props([
    'name',
    'id' => null,
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
])

@php
    $selectId = $id ?: 'px-select-' . preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $name);
    $bagError = (isset($errors) && $name) ? $errors->first($name) : null;
    $resolvedError = $error ?: $bagError;
    $hasError = filled($resolvedError);
    $hintId = $hint ? "{$selectId}-hint" : null;
    $errorId = $hasError ? "{$selectId}-error" : null;
    $describedBy = trim(implode(' ', array_filter([$hintId, $errorId])));
    $selectedValue = (string) old($name, $value);
@endphp

<div class="px-field">
    @if ($label)
        <label class="px-label" for="{{ $selectId }}">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="px-caption" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['px-select']) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selectedValue === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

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
