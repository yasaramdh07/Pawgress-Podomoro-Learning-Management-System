<x-layouts.app title="Catatan Belajar">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="px-chips" role="navigation" aria-label="Filter pemilik catatan">
                <x-px.chip
                    :href="route('notes.index', array_filter(['filter' => 'all', 'subject' => $selectedSubject, 'date' => $selectedDate]))"
                    :active="$filter === 'all'"
                >
                    Semua
                </x-px.chip>
                <x-px.chip
                    :href="route('notes.index', array_filter(['filter' => 'mine', 'subject' => $selectedSubject, 'date' => $selectedDate]))"
                    :active="$filter === 'mine'"
                >
                    Milikku
                </x-px.chip>
                <x-px.chip
                    :href="route('notes.index', array_filter(['filter' => 'partner', 'subject' => $selectedSubject, 'date' => $selectedDate]))"
                    :active="$filter === 'partner'"
                >
                    Pasangan
                </x-px.chip>
            </div>

            <x-px.button :href="route('notes.create')" icon="plus">Tulis catatan</x-px.button>
        </div>

        {{-- Filter tanggal dan mata pelajaran --}}
        <x-px.card title="Filter Catatan">
            <form method="GET" action="{{ route('notes.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="filter" value="{{ $filter }}">

                <div class="col-12 col-md-6 col-lg-5">
                    <x-px.select
                        name="subject"
                        label="Mata pelajaran"
                        placeholder="Semua mata pelajaran"
                        :options="array_combine($filterSubjects, $filterSubjects)"
                        :value="$selectedSubject"
                    />
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <x-px.input
                        name="date"
                        type="date"
                        label="Tanggal (WIB)"
                        :value="$selectedDate"
                    />
                </div>

                <div class="col-12 col-lg-3 d-flex flex-wrap gap-2">
                    <x-px.button type="submit" variant="lav" class="flex-grow-1">Terapkan</x-px.button>
                    @if ($selectedSubject !== '' || $selectedDate !== '')
                        <x-px.button :href="route('notes.index', ['filter' => $filter])" variant="ghost">Reset</x-px.button>
                    @endif
                </div>
            </form>
        </x-px.card>

        {{-- Ringkasan per mata pelajaran --}}
        @if ($summaries->isNotEmpty())
            <x-px.card title="Ringkasan Mata Pelajaran">
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    @foreach ($summaries as $summary)
                        <div class="col">
                            <div class="p-3 h-100 d-flex flex-column gap-2" style="background: var(--bg-deep); border: 2px solid var(--ink);">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <strong class="min-w-0">{{ $summary['subject'] }}</strong>
                                    <x-px.badge variant="info" icon="clock">{{ $summary['focus_minutes'] }}m fokus</x-px.badge>
                                </div>

                                @if ($summary['latest_note'])
                                    <div class="px-caption">
                                        Catatan terakhir:
                                        <a href="{{ route('notes.show', $summary['latest_note']) }}">
                                            {{ $summary['latest_note']->material }}
                                        </a>
                                        ({{ $summary['latest_note']->progress_percent }}%)
                                    </div>
                                @else
                                    <span class="px-caption">Belum ada catatan tertulis untuk topik ini.</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-px.card>
        @endif

        {{-- Daftar kartu ringkas --}}
        @if ($notes->isEmpty())
            <x-px.card>
                <div class="px-empty">
                    <x-px.wabul mood="sleepy" :size="96" />
                    <p class="px-prose m-0">Belum ada catatan belajar yang sesuai filter ini.</p>
                    <x-px.button :href="route('notes.create')" icon="plus">Tulis catatan</x-px.button>
                </div>
            </x-px.card>
        @else
            <div class="row row-cols-1 row-cols-md-2 g-4">
                @foreach ($notes as $note)
                    @php $isOwner = $note->user_id === $user->id; @endphp
                    <div class="col">
                        <x-px.card :title="$note->subject" class="h-100">
                            <x-slot:header>
                                <span class="px-caption">{{ jkt($note->created_at)->locale('id')->translatedFormat('j M Y') }}</span>
                            </x-slot:header>

                            <div class="d-flex flex-column gap-3 h-100">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @if ($note->is_private)
                                        <x-px.badge variant="private">Privat</x-px.badge>
                                    @endif

                                    @if ($note->session)
                                        <x-px.badge variant="done" icon="clock">{{ $note->session->actualFocusMinutes() }}m</x-px.badge>
                                    @endif

                                    @if (! $isOwner)
                                        <span class="px-partner-pill">
                                            <img src="{{ $note->user->avatarUrl() }}" alt="{{ $note->user->name }}" width="20" height="20">
                                            <span>{{ $note->user->name }}</span>
                                        </span>
                                    @endif
                                </div>

                                <a href="{{ route('notes.show', $note) }}" class="px-row-link">
                                    <strong>{{ $note->material }}</strong>
                                </a>

                                <div class="d-flex align-items-center gap-2">
                                    <div class="flex-grow-1">
                                        <x-px.progress :value="$note->progress_percent" variant="mint" label="Progres materi" />
                                    </div>
                                    <span class="px-caption">{{ $note->progress_percent }}%</span>
                                </div>

                                <p class="px-note-excerpt m-0">{{ $note->content }}</p>

                                <div class="mt-auto pt-1">
                                    <x-px.button :href="route('notes.show', $note)" variant="ghost">Baca catatan</x-px.button>
                                </div>
                            </div>
                        </x-px.card>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
