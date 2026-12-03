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
    $isPassword = $type === 'password';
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

    @if ($isPassword)
        <div class="px-input-wrap" data-px-password-wrap>
            <input
                id="{{ $inputId }}"
                name="{{ $name }}"
                type="password"
                @if ($required) required @endif
                @if ($hasError) aria-invalid="true" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->class(['px-input']) }}
            >
            <button
                type="button"
                class="px-input-toggle"
                data-px-password-toggle
                aria-controls="{{ $inputId }}"
                aria-label="Tampilkan password"
                aria-pressed="false"
            >
                <span data-px-eye-show><x-px.icon name="eye" :size="16" /></span>
                <span data-px-eye-hide hidden><x-px.icon name="eye-off" :size="16" /></span>
            </button>
        </div>
    @else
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
