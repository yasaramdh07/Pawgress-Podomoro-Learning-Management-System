@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
])

@php
    $inputId = $id ?: 'px-input-' . preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $name);
    $bagError = (isset($errors) && $name) ? $errors->first($name) : null;
    $resolvedError = $error ?: $bagError;
    $hasError = filled($resolvedError);
    $hintId = $hint ? "{$inputId}-hint" : null;
    $errorId = $hasError ? "{$inputId}-error" : null;
    $describedBy = trim(implode(' ', array_filter([$hintId, $errorId])));
    $resolvedValue = $type === 'password' ? null : (old($name, $value));
@endphp

<div class="px-field">
    @if ($label)
        <label class="px-label" for="{{ $inputId }}">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="px-caption" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($resolvedValue !== null) value="{{ $resolvedValue }}" @endif
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['px-input']) }}
    >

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
