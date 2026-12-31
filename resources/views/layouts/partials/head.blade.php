<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#2b1b4a">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Pawgress">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ isset($title) && $title !== '' ? $title . ' · ' : '' }}{{ config('app.name', 'Pawgress') }}</title>

<link rel="icon" href="/assets/brand/favicon.ico" sizes="48x48">
<link rel="icon" href="/assets/brand/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-utilities.min.css">
@php
    $assetV = fn (string $path) => asset($path) . '?v=' . (is_file(public_path($path)) ? filemtime(public_path($path)) : '0');
@endphp
<link rel="stylesheet" href="{{ $assetV('assets/css/pawgress.css') }}">

<script src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.12/dist/turbo.es2017-umd.js" defer></script>
<script src="{{ $assetV('assets/js/sound.js') }}" defer></script>
<script src="{{ $assetV('assets/js/pawgress.js') }}" defer></script>
<script src="{{ $assetV('assets/js/timer.js') }}" defer></script>
<script src="{{ $assetV('assets/js/note-tidy.js') }}" defer></script>
<script src="{{ $assetV('assets/js/music.js') }}" defer></script>
<script src="{{ $assetV('assets/js/alerts.js') }}" defer></script>
<script src="{{ $assetV('assets/js/money-input.js') }}" defer></script>
<script src="{{ $assetV('assets/js/pwa/register.js') }}" defer></script>
<script src="{{ $assetV('assets/js/pwa/platform.js') }}" defer></script>
<script src="{{ $assetV('assets/js/pwa/install.js') }}" defer></script>
<script src="{{ $assetV('assets/js/pwa/push.js') }}" defer></script>
