@props([
    'avatars' => [],
])

<span {{ $attributes->class(['px-shared-badge']) }}>
    @if (! empty($avatars))
        <span class="px-shared-badge__avatars" aria-hidden="true">
            @foreach (array_slice($avatars, 0, 2) as $avatarUrl)
                <img src="{{ $avatarUrl }}" alt="" width="24" height="24" class="px-shared-badge__avatar">
            @endforeach
        </span>
    @endif
    <x-px.icon name="users" :size="16" />
    <span>Berdua</span>
</span>
