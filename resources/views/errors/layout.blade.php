@props([
    'code' => '404',
    'title' => 'Terjadi kesalahan',
    'shortHeading' => null,
    'heading' => 'Ada yang salah',
    'message' => 'Halaman tidak dapat ditampilkan.',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2b1b4a">
    <title>{{ $code }} · {{ $title }} · {{ config('app.name', 'Pawgress') }}</title>
    <link rel="icon" href="/assets/brand/favicon.ico" sizes="48x48">
    <link rel="icon" href="/assets/brand/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-utilities.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/pawgress.css') }}">
</head>
<body>
    <a href="#main-content" class="px-skip-link">Lewati ke konten utama</a>
    <main id="main-content" class="px-guest" tabindex="-1">
        <div class="px-guest__inner">
            <img src="/assets/brand/logo-pawgress.svg" alt="Pawgress" class="px-guest__logo">

            <div class="w-100">
                <x-px.card :title="'Error ' . $code">
                    <div class="px-empty py-3">
                        <x-px.wabul mood="sad" :size="96" label="Wabul terlihat sedih" />

                        <div class="d-flex flex-column gap-2 align-items-center">
                            <h1 class="px-page-title">{{ $shortHeading ?: $heading }}</h1>
                            @if ($shortHeading)
                                <p class="px-prose m-0"><strong>{{ $heading }}</strong></p>
                            @endif
                            <p class="px-prose m-0">{{ $message }}</p>
                        </div>

                        <div class="d-flex flex-wrap justify-content-center gap-3">
                            <x-px.button href="{{ url('/') }}" icon="home">
                                Kembali ke beranda
                            </x-px.button>
                        </div>
                    </div>
                </x-px.card>
            </div>
        </div>
    </main>
</body>
</html>
