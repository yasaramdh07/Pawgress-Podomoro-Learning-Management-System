@props([
    'title' => 'Masuk',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body>
    <a href="#main-content" class="px-skip-link">Lewati ke konten utama</a>
    <main id="main-content" class="px-guest" tabindex="-1">
        <div class="px-guest__inner">
            <img src="/assets/brand/logo-pawgress.svg" alt="Pawgress" class="px-guest__logo">

            <div class="w-100">
                {{ $slot }}
            </div>
        </div>
    </main>

    <div class="px-toast-stack" aria-live="polite">
        @if (session('status'))
            <x-px.toast>{{ session('status') }}</x-px.toast>
        @endif
    </div>
</body>
</html>
