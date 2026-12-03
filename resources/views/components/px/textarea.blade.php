@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 4,
    'error' => null,
    'hint' => null,
    'required' => false,
])

@php
    $textareaId = $id ?: 'px-textarea-' . preg_replace('/[^a-zA-Z0-9_\-]/', '-', (string) $name);
    $bagError = (isset($errors) && $name) ? $errors->first($name) : null;
    $resolvedError = $error ?: $bagError;
    $hasError = filled($resolvedError);
    $hintId = $hint ? "{$textareaId}-hint" : null;
    $errorId = $hasError ? "{$textareaId}-error" : null;
    $describedBy = trim(implode(' ', array_filter([$hintId, $errorId])));
    $resolvedValue = old($name, $value);
@endphp

<div class="px-field">
    @if ($label)
        <label class="px-label" for="{{ $textareaId }}">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="px-caption" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ (int) $rows }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['px-textarea']) }}
    >{{ $resolvedValue }}</textarea>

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
