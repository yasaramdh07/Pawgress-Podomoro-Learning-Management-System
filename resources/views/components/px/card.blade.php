@props([
    'title' => null,
    'variant' => 'default',
])

<section {{ $attributes->class(['px-card', 'px-card--danger' => $variant === 'danger']) }}>
    @if ($title || isset($header))
        <header class="px-card__head">
            <span>{{ $title }}</span>
            @isset($header)
                <div>{{ $header }}</div>
            @endisset
        </header>
    @endif

    <div class="px-card__body">
        {{ $slot }}
    </div>
</section>
