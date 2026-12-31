<x-layouts.app title="Hari ini">
    <div class="d-flex flex-column gap-4">
        {{-- Sapaan & aksi utama --}}
        <section class="px-dash-greeting" aria-label="Sapaan pengguna">
            <div class="px-dash-greeting__user">
                <div class="px-dash-greeting__avatar">
                    <img
                        src="{{ $dashboard['greeting']['avatar_url'] }}"
                        alt="Foto profil {{ $dashboard['greeting']['name'] }}"
                        width="48"
                        height="48"
                    >
                </div>
                <div class="d-flex flex-column">
                    <strong>Halo, {{ $dashboard['greeting']['first_name'] }}!</strong>
                    <span class="px-caption">{{ $dashboard['greeting']['date_label'] }}</span>
                </div>
            </div>

            <div class="px-dash-greeting__actions">
                <x-px.badge variant="new" icon="flame">
                    {{ $dashboard['streak']['current'] }} hari
                </x-px.badge>

                <x-px.badge variant="info" icon="star">
                    Lv {{ $dashboard['level']['level'] }} · {{ $dashboard['level']['total_xp'] }} XP
                </x-px.badge>

                <x-px.button :href="route('timer.index')" icon="play" class="px-btn-mobile-full">
                    Mulai fokus
                </x-px.button>
            </div>
        </section>

        @if (! empty($dashboard['streak']['is_almost_broken']))
            <x-px.card title="Jaga Streak Hari Ini">
                <p class="m-0">Belum ada sesi hari ini. Satu sesi cukup buat jaga streak {{ $dashboard['streak']['current'] }} harimu.</p>
            </x-px.card>
        @endif

        {{-- Dialog Wabul --}}
        <x-px.dialog
            name="Wabul"
            :mood="$dashboard['wabul']['mood']"
            :avatarSize="96"
            :float="true"
            :type="$dashboard['wabul']['should_type']"
            :showNext="true"
        >
            {{ $dashboard['wabul']['message'] }}
        </x-px.dialog>

        {{-- Kartu Pasang Pawgress (tampil sekali per perangkat, bisa disembunyikan 7 hari) --}}
        <x-px.install-card :dismissible="true" />

        {{-- Banner ajakan aktifkan notifikasi (muncul bila perangkat mendukung & izin belum pernah ditanya) --}}
        @php
            $homeVapidPublicKey = trim((string) config('pawgress.push.vapid.public_key', ''));
        @endphp
        <section
            class="px-card px-push-invite-banner"
            data-px-push-banner
            data-vapid-public-key="{{ $homeVapidPublicKey }}"
            data-subscribe-url="{{ route('push.subscriptions.store') }}"
            aria-label="Ajakan mengaktifkan notifikasi"
            hidden
        >
            <div class="px-card__body d-flex flex-column gap-3">
                <div class="d-flex align-items-center gap-3">
                    <x-px.wabul mood="happy" :size="48" class="flex-shrink-0" />
                    <p class="px-prose m-0 min-w-0">
                        Aktifkan notifikasi biar alert dan pengingat sampai ke HP.
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-px.button id="btn-home-push-enable" type="button" icon="bell" data-px-push-banner-enable>
                        Aktifkan
                    </x-px.button>
                    <x-px.button type="button" variant="ghost" data-px-push-banner-dismiss>
                        Nanti
                    </x-px.button>
                </div>
            </div>
        </section>

        {{-- Dua kolom di desktop, satu kolom di HP --}}
        <div class="row g-4">
            <div class="col-12 col-lg-7 d-flex flex-column gap-4">
                <x-px.card title="Tugas hari ini">
                    <x-slot:header>
                        <x-px.button :href="route('tasks.index')" variant="lav" icon="plus" aria-label="Kelola tugas">
                            Kelola
                        </x-px.button>
                    </x-slot:header>

                    @if (empty($dashboard['tasks_today']))
                        <div class="px-empty py-3">
                            <p class="px-prose m-0">Belum ada tugas hari ini. Tambah satu biar Wabul ada kerjaan.</p>
                            <x-px.button :href="route('tasks.index')" variant="ghost" icon="plus">
                                Tambah tugas
                            </x-px.button>
                        </div>
                    @else
                        <ul class="px-dash-list">
                            @foreach ($dashboard['tasks_today'] as $task)
                                <li class="px-dash-row">
                                    <a href="{{ $task['edit_url'] }}" class="text-reset px-row-link flex-grow-1">
                                        {{ $task['title'] }}
                                    </a>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        @if (! empty($task['is_private']))
                                            <x-px.badge variant="private">Privat</x-px.badge>
                                        @endif
                                        <x-px.badge :variant="$task['badge_variant'] ?? 'info'">
                                            {{ $task['priority_label'] ?? '' }}
                                        </x-px.badge>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-px.card>

                <x-px.card title="Jadwal hari ini">
                    @if (empty($dashboard['schedules_today']))
                        <div class="px-empty py-3">
                            <p class="px-prose m-0">Belum ada jadwal atau agenda hari ini.</p>
                            <x-px.button :href="route('schedules.index')" variant="ghost" icon="calendar">
                                Lihat jadwal
                            </x-px.button>
                        </div>
                    @else
                        <ul class="px-dash-list">
                            @foreach ($dashboard['schedules_today'] as $item)
                                <li class="px-dash-row {{ ! empty($item['is_overlapping']) ? 'px-agenda-item--overlap ps-2' : '' }}">
                                    <div class="d-flex flex-column flex-grow-1" style="min-width: 0;">
                                        <span class="px-caption">{{ $item['time_label'] }}</span>
                                        @if (! empty($item['url']))
                                            <a href="{{ $item['url'] }}" class="text-reset px-row-link">{{ $item['title'] }}</a>
                                        @else
                                            <span class="px-prose">{{ $item['title'] }}</span>
                                        @endif
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                        @if (! empty($item['is_shared']))
                                            <x-px.shared-badge :avatars="$item['shared_avatars'] ?? []" />
                                        @endif
                                        @if (! empty($item['is_savings']))
                                            <x-px.badge variant="new" icon="coin">Celengan</x-px.badge>
                                        @endif
                                        @if (! empty($item['is_overlapping']))
                                            <x-px.badge variant="urgent" icon="alert">Tumpang tindih</x-px.badge>
                                        @endif
                                        <x-px.badge :variant="$item['source'] === 'task' ? 'new' : 'info'">
                                            {{ $item['source_label'] }}
                                        </x-px.badge>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-px.card>
            </div>

            <div class="col-12 col-lg-5 d-flex flex-column gap-4">
                <x-px.card title="Minggu ini">
                    <div class="d-flex flex-column gap-3">
                        <x-px.progress
                            :value="$dashboard['weekly']['progress_percent']"
                            variant="mint"
                            label="Fokus minggu ini"
                        />

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <strong>{{ $dashboard['weekly']['focus_minutes'] }}m fokus</strong>
                            <span class="px-caption">Target {{ $dashboard['weekly']['target_minutes'] }}m</span>
                        </div>

                        @if ($dashboard['weekly']['focus_minutes'] === 0)
                            <p class="px-caption m-0">
                                Belum ada sesi minggu ini. Satu sesi fokus langsung mengisi bar ini.
                            </p>
                        @endif
                    </div>
                </x-px.card>

                @if (! empty($dashboard['savings']))
                    @php $dashSavings = $dashboard['savings']; @endphp
                    <x-px.card title="Celengan">
                        <x-slot:header>
                            <a href="{{ $dashSavings['index_url'] }}" class="px-note-only-tag text-decoration-none">
                                <x-px.icon name="coin" :size="16" />
                                <span>Hanya mencatat</span>
                            </a>
                        </x-slot:header>

                        @if ($dashSavings['has_active'])
                            <a href="{{ $dashSavings['url'] }}" class="px-goal-card-link">
                                <div class="d-flex flex-column gap-3">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <x-px.icon :name="$dashSavings['category_icon']" :size="16" />
                                            <strong class="px-prose m-0">{{ $dashSavings['title'] }}</strong>
                                        </div>

                                        @if ($dashSavings['is_overdue'])
                                            <x-px.badge variant="urgent" icon="alert">Lewat deadline</x-px.badge>
                                        @endif
                                    </div>

                                    <div class="px-caption">
                                        {{ $dashSavings['category_label'] }}
                                        @if (! empty($dashSavings['activity_date_label']))
                                            · {{ $dashSavings['activity_date_label'] }}
                                        @endif
                                    </div>

                                    @if ($dashSavings['target'] !== null)
                                        <x-px.savings-chart-total :chart="$dashSavings['chart_total']" :compact="true" />

                                        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                                            <div>
                                                <x-px.money :amount="$dashSavings['collected']" size="sm" />
                                                <span class="px-caption">/</span>
                                                <x-px.money :amount="$dashSavings['target']" size="sm" />
                                            </div>
                                            <span class="px-caption" @if ($dashSavings['is_overdue']) style="color: var(--late);" @endif>
                                                {{ $dashSavings['time_label'] }}
                                            </span>
                                        </div>
                                    @else
                                        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                                            <div>
                                                <span class="px-caption">Terkumpul:</span>
                                                <x-px.money :amount="$dashSavings['collected']" size="sm" />
                                            </div>
                                            <span class="px-caption">{{ $dashSavings['time_label'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @else
                            <div class="px-empty py-3">
                                <p class="px-prose m-0">Belum ada target. Mulai satu?</p>
                                <x-px.button :href="$dashSavings['create_url']" variant="lav" icon="plus">
                                    Target baru
                                </x-px.button>
                            </div>
                        @endif
                    </x-px.card>
                @endif

                <x-px.card title="Pasangan">
                    @if ($dashboard['partner'])
                        <div class="d-flex flex-column gap-3">
                            <div class="px-dash-partner">
                                <div class="px-dash-partner__info">
                                    <div class="px-dash-partner__avatar">
                                        <img
                                            src="{{ $dashboard['partner']['avatar_url'] }}"
                                            alt="Avatar {{ $dashboard['partner']['name'] }}"
                                            width="40"
                                            height="40"
                                        >
                                    </div>
                                    <div class="d-flex flex-column">
                                        <strong>{{ $dashboard['partner']['name'] }}</strong>
                                        <span class="px-caption">&#64;{{ $dashboard['partner']['username'] }}</span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2">
                                    <x-px.badge variant="new" icon="flame">
                                        {{ $dashboard['partner']['streak'] }} hari
                                    </x-px.badge>
                                    <span class="px-caption">{{ $dashboard['partner']['weekly_minutes'] }}m</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <x-px.button :href="route('progress.index')" variant="ghost" icon="chart">
                                    Progres berdua
                                </x-px.button>
                                <x-px.button
                                    id="btn-send-alert-home"
                                    variant="lav"
                                    icon="bell"
                                    data-px-modal-open="send-alert-modal"
                                >
                                    Kirim alert
                                </x-px.button>
                            </div>
                        </div>
                    @else
                        <div class="px-empty py-3">
                            <p class="px-prose m-0">Belum ada akun pasangan yang terdaftar.</p>
                            <x-px.button :href="route('progress.index')" variant="ghost" icon="chart">
                                Progres berdua
                            </x-px.button>
                        </div>
                    @endif
                </x-px.card>
            </div>
        </div>
    </div>

    @include('partials.send-alert-modal')
    @include('partials.push-permission-modal')
</x-layouts.app>
