@php
    $activeGroups = [
        'overdue' => 'Lewat deadline',
        'today' => 'Hari ini',
        'upcoming' => 'Mendatang',
        'no_deadline' => 'Tanpa deadline',
    ];
    $totalActive = collect($activeGroups)->keys()->sum(fn ($k) => $groups[$k]->count());
    $totalAll = $totalActive + $groups['done']->count();
@endphp

<x-layouts.app title="Tugas">
    <div class="d-flex flex-column gap-4">
        {{-- Filter chip --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="px-chips" role="navigation" aria-label="Filter tugas">
                <x-px.chip :href="route('tasks.index', ['filter' => 'all'])" :active="$filter === 'all'">
                    Semua
                </x-px.chip>
                <x-px.chip :href="route('tasks.index', ['filter' => 'mine'])" :active="$filter === 'mine'">
                    Milikku
                </x-px.chip>
                <x-px.chip :href="route('tasks.index', ['filter' => 'partner'])" :active="$filter === 'partner'">
                    Pasangan
                </x-px.chip>
            </div>
        </div>

        {{-- Tambah cepat --}}
        <x-px.card title="Tambah cepat">
            <form method="POST" action="{{ route('tasks.store') }}" class="row g-3 align-items-end">
                @csrf
                <input type="hidden" name="filter" value="{{ $filter }}">

                <div class="col-12 col-md-5">
                    <x-px.input
                        name="title"
                        label="Judul tugas"
                        placeholder="Contoh: Laporan algoritma"
                        required
                    />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <x-px.input
                        name="deadline"
                        type="datetime-local"
                        label="Deadline (WIB)"
                    />
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <x-px.select
                        name="priority"
                        label="Prioritas"
                        :options="['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi']"
                        value="medium"
                    />
                </div>

                <div class="col-12 col-md-2 d-flex flex-column gap-2">
                    <label class="px-check">
                        <input type="checkbox" name="is_private" value="1" @checked(old('is_private'))>
                        <span>Privat</span>
                    </label>

                    <x-px.button type="submit" icon="plus" class="w-100">
                        Simpan tugas
                    </x-px.button>
                </div>
            </form>
        </x-px.card>

        {{-- Kondisi kosong --}}
        @if ($totalAll === 0)
            <x-px.card>
                <div class="px-empty">
                    <x-px.wabul mood="happy" :size="96" />
                    <p class="px-prose m-0">Belum ada tugas. Tambah satu biar Wabul ada kerjaan.</p>
                    <x-px.button type="button" icon="plus" data-px-quick-add-focus>
                        Tambah tugas
                    </x-px.button>
                </div>
            </x-px.card>
        @endif

        {{-- Kelompok tugas aktif --}}
        @foreach ($activeGroups as $groupKey => $groupLabel)
            @php $items = $groups[$groupKey]; @endphp
            <section
                class="px-task-group {{ $groupKey === 'overdue' ? 'px-task-group--overdue' : '' }}"
                data-px-task-group="{{ $groupKey }}"
                data-px-task-hide-when-empty="1"
                @if ($items->isEmpty()) hidden @endif
            >
                <header class="px-task-group__head">
                    <span>{{ $groupLabel }}</span>
                    <span class="px-caption" data-px-task-count>{{ $items->count() }}</span>
                </header>

                <ul class="px-task-list" data-px-task-list>
                    @foreach ($items as $task)
                        @include('pages.tasks._row', ['task' => $task, 'user' => $user])
                    @endforeach
                </ul>
            </section>
        @endforeach

        {{-- Kelompok Selesai (diciutkan) --}}
        <div data-px-task-group="done" data-px-task-hide-when-empty="1" @if ($groups['done']->isEmpty()) hidden @endif>
            <details class="px-task-group">
                <summary class="px-task-group__head px-task-group__summary">
                    <span>Selesai (klik untuk buka)</span>
                    <span class="px-caption" data-px-task-count>{{ $groups['done']->count() }}</span>
                </summary>

                <ul class="px-task-list" data-px-task-list>
                    @foreach ($groups['done'] as $task)
                        @include('pages.tasks._row', ['task' => $task, 'user' => $user])
                    @endforeach
                </ul>
            </details>
        </div>
    </div>

    <div class="px-fab" data-px-draggable="fab" data-px-drag-allow-button="1" title="Ketuk untuk tambah, tahan & geser untuk pindah posisi">
        <x-px.button type="button" icon="plus" data-px-quick-add-focus aria-label="Tambah cepat tugas">
            Tambah
        </x-px.button>
    </div>
</x-layouts.app>
