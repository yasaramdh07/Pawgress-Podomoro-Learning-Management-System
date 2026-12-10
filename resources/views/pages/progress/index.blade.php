<x-layouts.app title="Progres Berdua">
    <div class="d-flex flex-column gap-4">
        {{-- Dua kolom kartu setara: kiri kamu, kanan pasangan --}}
        <div class="row g-4">
            @foreach ([$progress['self'], $progress['partner']] as $index => $person)
                <div class="col-12 col-md-6">
                    @if ($person)
                        <x-px.card :title="$index === 0 ? 'Progres Kamu' : 'Progres Pasangan'" class="h-100">
                            <div class="d-flex flex-column gap-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <div class="px-dash-greeting__avatar">
                                            <img
                                                src="{{ $person['avatar_url'] }}"
                                                alt="Avatar {{ $person['name'] }}"
                                                width="48"
                                                height="48"
                                            >
                                        </div>
                                        <div class="d-flex flex-column min-w-0">
                                            <strong class="text-truncate">{{ $person['name'] }}</strong>
                                            <span class="px-caption">&#64;{{ $person['username'] }}</span>
                                        </div>
                                    </div>

                                    <x-px.badge variant="new" icon="flame">
                                        {{ $person['streak']['current'] }} hari
                                    </x-px.badge>
                                </div>

                                <div class="d-flex flex-column gap-1">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <span class="px-caption">
                                            Level {{ $person['level']['level'] }} · {{ $person['level']['total_xp'] }} XP
                                        </span>
                                        <span class="px-caption">
                                            {{ $person['level']['xp_into_level'] }} / {{ $person['level']['xp_per_level'] }} XP
                                        </span>
                                    </div>
                                    <x-px.progress
                                        :value="$person['level']['progress_percent']"
                                        variant="gold"
                                        label="Progres XP level"
                                    />
                                </div>

                                <div class="row g-2">
                                    <div class="col-6 col-md-12 col-xl-6">
                                        <div class="p-2" style="background: var(--bg-deep); border: 2px solid var(--ink);">
                                            <div class="px-caption">Fokus minggu ini</div>
                                            <strong>{{ $person['weekly_minutes'] }} menit</strong>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-12 col-xl-6">
                                        <div class="p-2" style="background: var(--bg-deep); border: 2px solid var(--ink);">
                                            <div class="px-caption">Tugas minggu ini</div>
                                            <strong>{{ $person['weekly_tasks'] }} selesai</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-caption">
                                    Hari ini: {{ $person['today_minutes'] }}m fokus ·
                                    {{ $person['today_sessions'] }} sesi ·
                                    {{ $person['today_tasks'] }} tugas
                                    @if ($person['streak']['longest'] > 0)
                                        · Rekor {{ $person['streak']['longest'] }} hari
                                    @endif
                                </div>

                                @if ($index === 1)
                                    <div class="pt-1">
                                        <x-px.button
                                            id="btn-send-alert-progress"
                                            variant="lav"
                                            icon="bell"
                                            data-px-modal-open="send-alert-modal"
                                        >
                                            Kirim alert
                                        </x-px.button>
                                    </div>
                                @endif
                            </div>
                        </x-px.card>
                    @else
                        <x-px.card title="Progres Pasangan" class="h-100">
                            <div class="px-empty py-3">
                                <x-px.wabul mood="happy" :size="64" />
                                <p class="px-prose m-0">Belum ada akun pasangan yang terdaftar.</p>
                            </div>
                        </x-px.card>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Papan minggu ini (Senin - Minggu, Asia/Jakarta) --}}
        <x-px.card title="Papan minggu ini">
            <x-slot:header>
                <span class="px-caption">{{ $progress['week_label'] }}</span>
            </x-slot:header>

            <div class="d-flex flex-column gap-4">
                @foreach ($progress['leaderboard'] as $entry)
                    <div class="d-flex flex-column gap-2">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <strong>{{ $entry['name'] }}</strong>
                                @if ($progress['prev_week_winner_id'] === $entry['user_id'])
                                    <x-px.badge variant="new" icon="trophy">Minggu lalu</x-px.badge>
                                @endif
                            </div>

                            <span class="px-caption">{{ $entry['weekly_minutes'] }} menit</span>
                        </div>

                        <x-px.progress
                            :value="$entry['bar_percent']"
                            :variant="$entry['is_self'] ? 'pink' : 'mint'"
                            label="Menit fokus mingguan {{ $entry['name'] }}"
                        />
                    </div>
                @endforeach

                <p class="px-prose m-0 pt-2" style="border-top: 2px solid var(--panel-2);">
                    {{ $progress['supportive_message'] }}
                </p>
            </div>
        </x-px.card>
    </div>

    @include('partials.send-alert-modal')
</x-layouts.app>
