@props([
    'name' => 'Wabul',
    'avatar' => null,
    'mood' => 'happy',
    'type' => false,
    'showNext' => false,
])

<div
    {{ $attributes->class(['px-dialog']) }}
    data-px-dialog
    data-px-type="{{ $type ? '1' : '0' }}"
>
    <span class="px-dialog__name">{{ $name }}</span>

    <div class="px-dialog__avatar">
        @if ($avatar)
            <img src="{{ $avatar }}" alt="{{ $name }}" width="48" height="48">
        @else
            <x-px.wabul :mood="$mood" :size="48" />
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
