@props([
    'name' => 'Wabul',
    'avatar' => null,
    'mood' => 'happy',
    'avatarSize' => 48,
    'float' => false,
    'type' => false,
    'showNext' => false,
])

@php
    $size = (int) $avatarSize;
@endphp

<div
    {{ $attributes->class(['px-dialog']) }}
    data-px-dialog
    data-px-type="{{ $type ? '1' : '0' }}"
>
    <span class="px-dialog__name">{{ $name }}</span>

    <div
        class="px-dialog__avatar {{ $size >= 96 ? 'px-dialog__avatar--lg' : '' }}"
        style="width: {{ $size }}px; height: {{ $size }}px;"
    >
        @if ($avatar)
            <img src="{{ $avatar }}" alt="{{ $name }}" width="{{ $size }}" height="{{ $size }}">
        @else
            <x-px.wabul :mood="$mood" :size="$size" :float="$float" />
        @endif
    </div>

    <div class="px-dialog__body">
        <p class="px-dialog__text" data-px-dialog-text>{{ $slot }}</p>

        @if ($showNext)
            <span class="px-dialog__next" data-px-dialog-next aria-hidden="true">
                <x-px.icon name="play" :size="16" />
            </span>
        @endif
    </div>
</div>
