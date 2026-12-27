@props([
    'extra' => null,
])

<div {{ $attributes->class(['px-tool-privacy']) }}>
    <x-px.icon name="lock" :size="16" />
    <div class="d-flex flex-column min-w-0">
        <span>Berkas diproses di perangkatmu dan tidak diunggah.</span>
        @if ($extra)
            <span class="px-caption">{{ $extra }}</span>
        @endif
    </div>
</div>
