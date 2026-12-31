@props([
    'name',
    'label',
    'id' => null,
    'checked' => false,
    'hint' => null,
    'disabled' => false,
])

@php
    $inputId = $id ?: 'px-switch-' . preg_replace('/[^a-z0-9\-_]/i', '-', $name);
    $isChecked = (bool) $checked;
@endphp

<div {{ $attributes->class(['px-switch-row', 'is-disabled' => $disabled]) }}>
    <label for="{{ $inputId }}" class="px-switch-row__label">
        <span class="px-switch-row__text">{{ $label }}</span>
        @if ($hint)
            <span class="px-caption">{{ $hint }}</span>
        @endif
    </label>

    <label for="{{ $inputId }}" class="px-switch">
        <input
            id="{{ $inputId }}"
            type="checkbox"
            role="switch"
            name="{{ $name }}"
            value="1"
            class="px-switch__input"
            aria-checked="{{ $isChecked ? 'true' : 'false' }}"
            data-px-switch-input
            @checked($isChecked)
            @disabled($disabled)
        >
        <span class="px-switch__track" aria-hidden="true">
            <span class="px-switch__state px-switch__state--on">Aktif</span>
            <span class="px-switch__state px-switch__state--off">Mati</span>
            <span class="px-switch__thumb"></span>
        </span>
    </label>
</div>
