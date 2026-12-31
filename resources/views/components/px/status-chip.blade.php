@props([
    'status' => 'inactive',
])

@php
    $presets = [
        'active' => [
            'class' => 'px-status-chip--mint',
            'icon' => 'check',
            'text' => 'Aktif di perangkat ini',
        ],
        'inactive' => [
            'class' => 'px-status-chip--lav',
            'icon' => 'bell',
            'text' => 'Belum diaktifkan',
        ],
        'blocked' => [
            'class' => 'px-status-chip--coral',
            'icon' => 'lock',
            'text' => 'Diblokir di browser',
        ],
        'needs_install' => [
            'class' => 'px-status-chip--gold',
            'icon' => 'info',
            'text' => 'Pasang ke Layar Utama dulu',
        ],
        'unsupported' => [
            'class' => 'px-status-chip--dim',
            'icon' => 'close',
            'text' => 'Browser ini belum mendukung notifikasi',
        ],
    ];

    $resolved = $presets[$status] ?? $presets['inactive'];
@endphp

<div
    {{ $attributes->class(['px-status-chip', $resolved['class']]) }}
    role="status"
    aria-live="polite"
    data-px-status-chip
    data-px-status="{{ array_key_exists($status, $presets) ? $status : 'inactive' }}"
>
    <span class="px-status-chip__icons" aria-hidden="true">
        <span data-px-status-icon="active" @if ($status !== 'active') hidden @endif><x-px.icon name="check" :size="16" /></span>
        <span data-px-status-icon="inactive" @if ($status !== 'inactive') hidden @endif><x-px.icon name="bell" :size="16" /></span>
        <span data-px-status-icon="blocked" @if ($status !== 'blocked') hidden @endif><x-px.icon name="lock" :size="16" /></span>
        <span data-px-status-icon="needs_install" @if ($status !== 'needs_install') hidden @endif><x-px.icon name="info" :size="16" /></span>
        <span data-px-status-icon="unsupported" @if ($status !== 'unsupported') hidden @endif><x-px.icon name="close" :size="16" /></span>
    </span>
    <span data-px-status-text>{{ $resolved['text'] }}</span>
</div>
