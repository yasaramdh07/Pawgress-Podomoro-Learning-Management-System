@props([
    'title' => 'Beranda',
    'unreadMessages' => 0,
])

@php
    $navPrimary = [
        ['label' => 'Beranda', 'route' => 'home', 'icon' => 'home', 'badge' => 0],
        ['label' => 'Tugas', 'route' => 'tasks.index', 'icon' => 'checklist', 'badge' => 0],
        ['label' => 'Timer', 'route' => 'timer.index', 'icon' => 'clock', 'badge' => 0],
        ['label' => 'Progres', 'route' => 'progress.index', 'icon' => 'chart', 'badge' => 0],
        ['label' => 'Pesan', 'route' => 'messages.index', 'icon' => 'mail', 'badge' => (int) $unreadMessages],
    ];

    $navSecondary = [
        ['label' => 'Jadwal & Agenda', 'route' => 'schedules.index', 'icon' => 'calendar'],
        ['label' => 'Catatan Belajar', 'route' => 'notes.index', 'icon' => 'note'],
        ['label' => 'Celengan', 'route' => 'savings.index', 'icon' => 'coin'],
        ['label' => 'Alat', 'route' => 'tools.index', 'icon' => 'wrench'],
        ['label' => 'Musik', 'route' => 'music.index', 'icon' => 'music'],
        ['label' => 'Game', 'route' => 'game.index', 'icon' => 'gamepad'],
        ['label' => 'Tanya Wabul', 'route' => 'ai.index', 'icon' => 'paw'],
        ['label' => 'Alert', 'route' => 'alerts.index', 'icon' => 'bell'],
        ['label' => 'Notifikasi', 'route' => 'notifications.index', 'icon' => 'settings'],
        ['label' => 'Profil', 'route' => 'profile.index', 'icon' => 'user'],
    ];

    $desktopNav = [
        ['label' => 'Beranda', 'route' => 'home', 'icon' => 'home', 'badge' => 0],
        ['label' => 'Tugas', 'route' => 'tasks.index', 'icon' => 'checklist', 'badge' => 0],
        ['label' => 'Jadwal & Agenda', 'route' => 'schedules.index', 'icon' => 'calendar', 'badge' => 0],
        ['label' => 'Timer Fokus', 'route' => 'timer.index', 'icon' => 'clock', 'badge' => 0],
        ['label' => 'Catatan Belajar', 'route' => 'notes.index', 'icon' => 'note', 'badge' => 0],
        ['label' => 'Celengan', 'route' => 'savings.index', 'icon' => 'coin', 'badge' => 0],
        ['label' => 'Alat', 'route' => 'tools.index', 'icon' => 'wrench', 'badge' => 0],
        ['label' => 'Progres Berdua', 'route' => 'progress.index', 'icon' => 'chart', 'badge' => 0],
        ['label' => 'Pesan', 'route' => 'messages.index', 'icon' => 'mail', 'badge' => (int) $unreadMessages],
        ['label' => 'Alert', 'route' => 'alerts.index', 'icon' => 'bell', 'badge' => 0],
        ['label' => 'Musik', 'route' => 'music.index', 'icon' => 'music', 'badge' => 0],
        ['label' => 'Game', 'route' => 'game.index', 'icon' => 'gamepad', 'badge' => 0],
        ['label' => 'Tanya Wabul', 'route' => 'ai.index', 'icon' => 'paw', 'badge' => 0],
        ['label' => 'Notifikasi', 'route' => 'notifications.index', 'icon' => 'settings', 'badge' => 0],
        ['label' => 'Profil', 'route' => 'profile.index', 'icon' => 'user', 'badge' => 0],
    ];

    $currentUser = auth()->user();
    $avatarUrl = $currentUser?->avatarUrl() ?? '/assets/brand/logo-icon.svg';
    $avatarAlt = $currentUser ? 'Avatar ' . $currentUser->name : 'Avatar';

    $isNavActive = fn (string $routeName): bool => match ($routeName) {
        'game.index' => request()->routeIs('game.*'),
        'savings.index' => request()->routeIs('savings.*'),
        'tools.index' => request()->routeIs('tools.*'),
        default => request()->routeIs($routeName),
    };

    $isSecondaryActive = collect($navSecondary)->contains(fn ($item) => $isNavActive($item['route']))
        || (app()->isLocal() && request()->routeIs('styleguide*'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body>
    <a href="#main-content" class="px-skip-link">Lewati ke konten utama</a>
    <div class="px-shell">
        <aside class="px-sidebar" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="px-sidebar__brand">
                <img src="/assets/brand/logo-pawgress.svg" alt="Pawgress" class="px-sidebar__logo">
            </a>

            <nav class="px-sidebar__nav">
                @foreach ($desktopNav as $item)
                    @php $active = $isNavActive($item['route']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        class="px-sidebar__link {{ $active ? 'is-active' : '' }}"
                        @if ($active) aria-current="page" @endif
                    >
                        <span class="px-sidebar__link-main">
                            <x-px.icon :name="$item['icon']" :size="16" />
                            <span>{{ $item['label'] }}</span>
                        </span>
                        @if ($item['route'] === 'messages.index')
                            <span class="px-sidebar__count" data-px-unread-badge @if ($item['badge'] <= 0) hidden @endif>{{ $item['badge'] }}</span>
                        @elseif ($item['route'] === 'alerts.index' && ! empty($hasUnseenAlertReplies))
                            <span class="px-bell-dot px-bell-dot--inline" aria-label="Ada balasan alert baru"></span>
                        @endif
                    </a>
                @endforeach

                @if (app()->isLocal())
                    @php $styleguideActive = request()->routeIs('styleguide*'); @endphp
                    <a
                        href="{{ route('styleguide') }}"
                        class="px-sidebar__link {{ $styleguideActive ? 'is-active' : '' }}"
                        @if ($styleguideActive) aria-current="page" @endif
                    >
                        <span class="px-sidebar__link-main">
                            <x-px.icon name="star" :size="16" />
                            <span>Styleguide</span>
                        </span>
                    </a>
                @endif
            </nav>

            @if ($currentUser)
                <div class="px-sidebar__footer">
                    <a href="{{ route('profile.index') }}" class="px-sidebar__user">
                        <img src="{{ $avatarUrl }}" alt="{{ $avatarAlt }}" width="32" height="32">
                        <span class="px-sidebar__user-meta">
                            <strong>{{ $currentUser->name }}</strong>
                            <span class="px-caption">&#64;{{ $currentUser->username }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-px.button type="submit" variant="ghost" class="w-100">Keluar</x-px.button>
                    </form>
                </div>
            @endif
        </aside>

        <header class="px-mobile-header">
            <a href="{{ route('home') }}" class="px-mobile-header__brand">
                <img src="/assets/brand/logo-icon.svg" alt="Pawgress" class="px-mobile-header__logo">
                <span class="px-mobile-header__title">{{ $title }}</span>
            </a>

            <div class="d-flex align-items-center gap-2">
                @if (! empty($headerStats))
                    <a href="{{ route('progress.index') }}" class="px-badge px-badge--new text-decoration-none" title="Level {{ $headerStats['level'] }} · {{ $headerStats['xp'] }} XP">
                        <x-px.icon name="flame" :size="16" />
                        <span>{{ $headerStats['streak'] }}</span>
                    </a>
                @endif

                <a href="{{ route('alerts.index') }}" class="px-bell-link" aria-label="Riwayat alert">
                    <x-px.icon name="bell" :size="16" />
                    @if (! empty($hasUnseenAlertReplies))
                        <span class="px-bell-dot" aria-hidden="true"></span>
                    @endif
                </a>

                <a href="{{ route('profile.index') }}" class="px-avatar-link" aria-label="Profil pengguna">
                    <img src="{{ $avatarUrl }}" alt="{{ $avatarAlt }}" width="32" height="32">
                </a>
            </div>
        </header>

        <main id="main-content" class="px-main" tabindex="-1">
            <div class="px-content">
                <header class="px-desktop-header">
                    <h1 class="px-page-title">{{ $title }}</h1>

                    <div class="d-flex align-items-center gap-3">
                        @if (! empty($headerStats))
                            <a href="{{ route('progress.index') }}" class="px-badge px-badge--new text-decoration-none">
                                <x-px.icon name="flame" :size="16" />
                                <span>{{ $headerStats['streak'] }} hari</span>
                            </a>
                            <a href="{{ route('progress.index') }}" class="px-badge px-badge--info text-decoration-none">
                                <x-px.icon name="star" :size="16" />
                                <span>Lv {{ $headerStats['level'] }} · {{ $headerStats['xp'] }} XP</span>
                            </a>
                        @endif

                        <a href="{{ route('alerts.index') }}" class="px-bell-link" aria-label="Riwayat alert">
                            <x-px.icon name="bell" :size="16" />
                            @if (! empty($hasUnseenAlertReplies))
                                <span class="px-bell-dot" aria-hidden="true"></span>
                            @endif
                        </a>

                        <a href="{{ route('profile.index') }}" class="px-avatar-link" aria-label="Profil pengguna">
                            <img src="{{ $avatarUrl }}" alt="{{ $avatarAlt }}" width="32" height="32">
                        </a>
                    </div>
                </header>

                @if (session('level_up'))
                    <div class="mb-4" data-px-level-up="{{ session('level_up') }}">
                        <x-px.dialog name="Wabul" mood="excited" :float="true">
                            Selamat! Kamu naik ke Level {{ session('level_up') }}! Teruskan semangat belajarmu.
                        </x-px.dialog>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>

    <div id="px-more-menu" class="px-more-menu" hidden aria-label="Menu lainnya">
        @foreach ($navSecondary as $item)
            @php $active = $isNavActive($item['route']); @endphp
            <a
                href="{{ route($item['route']) }}"
                class="px-more-menu__link {{ $active ? 'is-active' : '' }}"
                @if ($active) aria-current="page" @endif
            >
                <x-px.icon :name="$item['icon']" :size="16" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach

        @if (app()->isLocal())
            <a
                href="{{ route('styleguide') }}"
                class="px-more-menu__link {{ request()->routeIs('styleguide*') ? 'is-active' : '' }}"
            >
                <x-px.icon name="star" :size="16" />
                <span>Styleguide (Local)</span>
            </a>
        @endif
    </div>

    <nav class="px-bottom-nav" aria-label="Navigasi bawah">
        @foreach ($navPrimary as $item)
            @php $active = request()->routeIs($item['route']); @endphp
            <a
                href="{{ route($item['route']) }}"
                class="px-bottom-nav__item {{ $active ? 'is-active' : '' }}"
                @if ($active) aria-current="page" @endif
            >
                <span class="px-bottom-nav__icon-wrap">
                    <x-px.icon :name="$item['icon']" :size="16" />
                    @if ($item['route'] === 'messages.index')
                        <span class="px-bottom-nav__badge" data-px-unread-badge @if ($item['badge'] <= 0) hidden @endif>{{ $item['badge'] }}</span>
                    @endif
                </span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach

        <button
            type="button"
            class="px-bottom-nav__item {{ $isSecondaryActive ? 'is-active' : '' }}"
            data-px-more-toggle
            aria-expanded="false"
            aria-controls="px-more-menu"
        >
            <x-px.icon name="dots" :size="16" />
            <span>Lainnya</span>
        </button>
    </nav>

    @if ($currentUser)
        <span id="px-unread-poller" data-px-unread-url="{{ route('messages.unread-count') }}" hidden></span>
        <div
            id="px-mini-timer"
            class="px-mini-timer"
            data-turbo-permanent
            data-authenticated="1"
            data-state-url="{{ route('timer.state') }}"
            data-advance-url="{{ route('timer.advance') }}"
            data-timer-url="{{ route('timer.index') }}"
            data-px-draggable="mini-timer"
            data-px-drag-handle=".px-mini-timer__drag"
            hidden
        >
            <div class="px-mini-timer__drag" title="Geser mini-timer">
                <span class="px-drag-grip" aria-hidden="true">::</span>
                <span>Timer Fokus</span>
            </div>

            <div class="px-mini-timer__row">
                <div class="px-mini-timer__info">
                    <span class="px-mini-timer__phase" data-px-mini-phase>Fokus</span>
                    <span class="px-mini-timer__time" data-px-mini-time>25:00</span>
                    <span class="px-caption text-truncate" data-px-mini-label hidden></span>
                    <span class="px-subject-chip mt-1" data-px-mini-subject hidden>
                        <x-px.icon name="book" :size="16" />
                        <span data-px-mini-subject-text></span>
                    </span>
                </div>
                <x-px.button :href="route('timer.index')" variant="lav">Buka</x-px.button>
            </div>
        </div>

        <aside
            id="px-music-player"
            class="px-music-player"
            data-turbo-permanent
            data-tracks-url="{{ route('music.tracks') }}"
            data-px-draggable="music-player"
            data-px-drag-handle=".px-music-player__head"
            aria-label="Pemutar musik YouTube"
            hidden
        >
            <div class="px-music-player__head" title="Geser pemutar musik">
                <div class="px-music-player__title-wrap">
                    <span class="px-drag-grip" aria-hidden="true">::</span>
                    <x-px.icon name="music" :size="16" />
                    <strong class="px-music-player__title" data-px-music-title>Pemutar Musik</strong>
                </div>
                <div class="px-music-player__head-actions">
                    <button
                        type="button"
                        class="px-music-icon-btn"
                        data-px-overlay-dock
                        hidden
                        title="Kembalikan posisi pemutar"
                        aria-label="Kembalikan posisi pemutar"
                    >
                        Dock
                    </button>
                    <button
                        type="button"
                        class="px-music-icon-btn"
                        data-px-music-collapse
                        aria-expanded="true"
                        aria-label="Lipat atau buka pemutar musik"
                    >
                        Lipat
                    </button>
                    <button
                        type="button"
                        class="px-music-icon-btn px-music-icon-btn--close"
                        data-px-music-close
                        aria-label="Hentikan dan tutup pemutar musik"
                    >
                        <x-px.icon name="close" :size="16" />
                    </button>
                </div>
            </div>

            <div class="px-music-player__body">
                <div class="px-music-player__stage">
                    <div id="px-music-yt-frame" data-px-music-frame></div>
                </div>

                <div class="px-music-status px-caption" data-px-music-status hidden></div>

                <div class="px-music-player__controls">
                    <div class="px-music-player__btn-row">
                        <button type="button" class="px-btn px-btn--lav px-music-ctrl-btn" data-px-music-playpause>
                            Putar
                        </button>
                        <button type="button" class="px-btn px-btn--ghost px-music-ctrl-btn" data-px-music-next>
                            Lanjut
                        </button>
                        <button
                            type="button"
                            class="px-chip px-music-loop-chip"
                            data-px-music-loop
                            aria-pressed="false"
                        >
                            Ulang
                        </button>
                    </div>

                    <label class="px-music-volume-wrap">
                        <span class="px-caption">Vol</span>
                        <input
                            type="range"
                            min="0"
                            max="100"
                            value="70"
                            class="px-music-volume"
                            aria-label="Volume musik"
                            data-px-music-volume
                        >
                    </label>
                </div>
            </div>
        </aside>

        @include('partials.alert-overlay')
    @endif

    <div class="px-toast-stack" aria-live="polite">
        @if (session('savings_milestone'))
            <x-px.toast
                wabul="excited"
                :duration="6000"
                data-px-milestone="{{ (int) session('savings_milestone') }}"
            >
                <strong>Wah, sudah {{ (int) session('savings_milestone') }}%!</strong>
                @if (session('status'))
                    <span class="d-block px-caption">{{ session('status') }}</span>
                @endif
            </x-px.toast>
        @elseif (session('status'))
            <x-px.toast
                :variant="session('status_variant', 'success')"
                :undo-url="session('undo_url')"
                :duration="session('undo_url') ? 10000 : 4000"
            >
                {{ session('status') }}
            </x-px.toast>
        @endif
    </div>
</body>
</html>
