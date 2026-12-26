@php
    $partnerFlag = $includePartner ? '1' : '0';
    $togglePartnerFlag = $includePartner ? '0' : '1';
@endphp

<x-layouts.app title="Jadwal & Agenda">
    <div class="d-flex flex-column gap-4">
        {{-- Tab utama + chip lihat milik pasangan --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="px-chips" role="navigation" aria-label="Tab jadwal dan agenda">
                <x-px.chip
                    :href="route('schedules.index', ['tab' => 'routine', 'days' => $days, 'partner' => $partnerFlag])"
                    :active="$tab === 'routine'"
                    icon="calendar"
                >
                    Jadwal rutin
                </x-px.chip>
                <x-px.chip
                    :href="route('schedules.index', ['tab' => 'agenda', 'days' => $days, 'partner' => $partnerFlag])"
                    :active="$tab === 'agenda'"
                    icon="clock"
                >
                    Agenda
                </x-px.chip>
            </div>

            <x-px.chip
                :href="route('schedules.index', ['tab' => $tab, 'days' => $days, 'partner' => $togglePartnerFlag])"
                :active="$includePartner"
                icon="user"
            >
                Lihat milik pasangan
            </x-px.chip>
        </div>

        @if ($tab === 'routine')
            {{-- Form tambah jadwal rutin --}}
            <x-px.card title="Tambah jadwal rutin">
                <form method="POST" action="{{ route('schedules.store') }}" class="row g-3 align-items-end">
                    @csrf
                    <input type="hidden" name="partner" value="{{ $partnerFlag }}">

                    <div class="col-12 col-lg-4">
                        <x-px.input
                            name="title"
                            label="Judul jadwal"
                            placeholder="Contoh: Kuliah jaringan"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <x-px.select
                            name="type"
                            label="Jenis"
                            :options="['class' => 'Kuliah', 'teaching' => 'Ngajar', 'study' => 'Belajar', 'other' => 'Lainnya']"
                            value="study"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <x-px.select
                            name="day_of_week"
                            label="Hari"
                            :options="\App\Models\Schedule::DAYS"
                            :value="jkt_today()->dayOfWeekIso"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <x-px.input
                            name="start_time"
                            type="time"
                            label="Mulai"
                            value="09:00"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <x-px.input
                            name="end_time"
                            type="time"
                            label="Selesai"
                            value="10:30"
                            required
                        />
                    </div>

                    <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <label class="px-check">
                            <input type="checkbox" name="is_private" value="1" @checked(old('is_private'))>
                            <span>Privat (tidak terlihat oleh pasangan)</span>
                        </label>

                        <x-px.button type="submit" icon="plus">Simpan jadwal</x-px.button>
                    </div>
                </form>
            </x-px.card>

            {{-- Grid Senin - Minggu --}}
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3">
                @foreach (\App\Models\Schedule::DAYS as $dayNum => $dayName)
                    @php $dayItems = $routineGrid[$dayNum]; @endphp
                    <div class="col">
                        <x-px.card :title="$dayName" class="h-100">
                            @if ($dayItems->isEmpty())
                                <p class="px-caption m-0">Kosong.</p>
                            @else
                                <ul class="px-agenda-list">
                                    @foreach ($dayItems as $schedule)
                                        @php $isOwner = $schedule->user_id === $user->id; @endphp
                                        <li class="px-agenda-item {{ ! $isOwner ? 'px-agenda-item--partner' : '' }}">
                                            <div class="d-flex flex-column gap-1">
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                    <span class="px-caption">{{ $schedule->start_time }} - {{ $schedule->end_time }}</span>
                                                    <x-px.badge variant="info">{{ $schedule->typeLabel() }}</x-px.badge>
                                                </div>

                                                <strong>{{ $schedule->title }}</strong>

                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    @if ($schedule->is_private)
                                                        <x-px.badge variant="private">Privat</x-px.badge>
                                                    @endif

                                                    @if (! $isOwner)
                                                        <span class="px-partner-pill">
                                                            <img src="{{ $schedule->user->avatarUrl() }}" alt="{{ $schedule->user->name }}" width="20" height="20">
                                                            <span>{{ $schedule->user->name }}</span>
                                                        </span>
                                                    @endif
                                                </div>

                                                @if ($isOwner)
                                                    <div class="px-actions-split pt-1">
                                                        <x-px.button :href="route('schedules.edit', $schedule)" variant="ghost">
                                                            Edit
                                                        </x-px.button>
                                                        <x-px.button
                                                            id="btn-del-schedule-{{ $schedule->id }}"
                                                            variant="danger"
                                                            icon="trash"
                                                            class="px-action-danger"
                                                            data-px-modal-open="del-schedule-{{ $schedule->id }}"
                                                            aria-label="Hapus {{ $schedule->title }}"
                                                        >
                                                            Hapus
                                                        </x-px.button>
                                                    </div>

                                                    <x-px.modal id="del-schedule-{{ $schedule->id }}" title="Hapus jadwal ini?">
                                                        <p class="m-0">Hapus jadwal rutin "{{ $schedule->title }}"?</p>
                                                        <x-slot:footer>
                                                            <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                                                            <form method="POST" action="{{ route('schedules.destroy', $schedule) }}">
                                                                @csrf
                                                                @method('DELETE')
                                                                <x-px.button type="submit" variant="danger" icon="trash">Hapus jadwal</x-px.button>
                                                            </form>
                                                        </x-slot:footer>
                                                    </x-px.modal>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </x-px.card>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Tab Agenda 3 / 7 hari --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="px-chips" role="navigation" aria-label="Rentang hari agenda">
                    <x-px.chip
                        :href="route('schedules.index', ['tab' => 'agenda', 'days' => 3, 'partner' => $partnerFlag])"
                        :active="$days === 3"
                    >
                        3 hari
                    </x-px.chip>
                    <x-px.chip
                        :href="route('schedules.index', ['tab' => 'agenda', 'days' => 7, 'partner' => $partnerFlag])"
                        :active="$days === 7"
                    >
                        7 hari
                    </x-px.chip>
                </div>
            </div>

            {{-- Tambah agenda sekali jalan --}}
            <x-px.card title="Tambah agenda">
                <form
                    method="POST"
                    action="{{ route('events.store') }}"
                    class="row g-3 align-items-end"
                    data-px-shared-form
                    data-px-was-private="0"
                >
                    @csrf
                    <input type="hidden" name="days" value="{{ $days }}">
                    <input type="hidden" name="partner" value="{{ $partnerFlag }}">

                    <div class="col-12 col-lg-4">
                        <x-px.input
                            name="title"
                            label="Judul agenda"
                            placeholder="Contoh: Bimbingan skripsi"
                            required
                        />
                    </div>

                    <div class="col-12 col-md-4 col-lg-3">
                        <x-px.input
                            name="date"
                            type="date"
                            label="Tanggal (WIB)"
                            :value="jkt_today()->toDateString()"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                        <x-px.input
                            name="start_time"
                            type="time"
                            label="Mulai (opsional)"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <x-px.input
                            name="end_time"
                            type="time"
                            label="Selesai (opsional)"
                        />
                    </div>

                    @if (session('shared_conflicts'))
                        <div class="col-12">
                            <div class="px-conflict-banner" role="status">
                                <div class="px-conflict-banner__head">
                                    <x-px.icon name="warning" :size="16" />
                                    <span>Peringatan bentrok</span>
                                </div>
                                @foreach (session('shared_conflicts') as $conflictText)
                                    <p class="px-caption m-0">{{ $conflictText }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <x-px.input
                            name="notes"
                            label="Catatan (opsional)"
                            placeholder="Lokasi, link, atau hal yang perlu dibawa"
                        />
                    </div>

                    <div class="col-12 d-flex flex-column gap-2">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex flex-column gap-1">
                                <label class="px-check">
                                    <input
                                        type="checkbox"
                                        name="is_shared"
                                        value="1"
                                        data-px-shared-toggle
                                        @checked(old('is_shared'))
                                    >
                                    <span>Agenda berdua</span>
                                </label>
                                <span class="px-hint">Pasangan bisa melihat dan mengedit agenda ini.</span>
                            </div>

                            <div class="d-flex flex-column gap-1">
                                <label class="px-check">
                                    <input
                                        type="checkbox"
                                        name="is_private"
                                        value="1"
                                        data-px-private-checkbox
                                        @checked(old('is_private') && ! old('is_shared'))
                                        @disabled((bool) old('is_shared'))
                                    >
                                    <span>Privat (tidak terlihat oleh pasangan)</span>
                                </label>
                                <span class="px-hint" data-px-shared-private-hint @if (! old('is_shared')) hidden @endif>
                                    Agenda berdua otomatis tidak privat.
                                </span>
                            </div>

                            <x-px.button type="submit" icon="plus" class="px-btn-mobile-full">Simpan agenda</x-px.button>
                        </div>
                    </div>
                </form>
            </x-px.card>

            {{-- Daftar hari agenda --}}
            <div class="d-flex flex-column gap-3">
                @foreach ($agendaDays as $day)
                    <x-px.card :title="$day['label'] . ($day['is_today'] ? ' (Hari ini)' : '')">
                        @if (empty($day['items']))
                            <p class="px-caption m-0">Tidak ada jadwal atau deadline.</p>
                        @else
                            <ul class="px-agenda-list">
                                @foreach ($day['items'] as $item)
                                    <li class="px-agenda-item {{ ! empty($item['is_shared']) ? 'px-agenda-item--shared' : ($item['is_partner'] ? 'px-agenda-item--partner' : '') }} {{ $item['is_overlapping'] ? 'px-agenda-item--overlap' : '' }}">
                                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                                            <div class="d-flex flex-column gap-1 flex-grow-1" style="min-width: 0;">
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <span class="px-caption">{{ $item['time_label'] }}</span>

                                                    <x-px.badge :variant="$item['source'] === 'task' ? 'new' : 'info'">
                                                        {{ $item['source_label'] }}
                                                    </x-px.badge>

                                                    @if (! empty($item['is_shared']))
                                                        <x-px.shared-badge :avatars="$item['shared_avatars'] ?? []" />
                                                    @endif

                                                    @if (! empty($item['is_savings']))
                                                        <x-px.badge variant="new" icon="coin">Celengan</x-px.badge>
                                                    @endif

                                                    @if ($item['is_overlapping'])
                                                        <x-px.badge variant="urgent" icon="alert">
                                                            Tumpang tindih
                                                        </x-px.badge>
                                                    @endif

                                                    @if ($item['is_private'])
                                                        <x-px.badge variant="private">Privat</x-px.badge>
                                                    @endif
                                                </div>

                                                @if ($item['url'])
                                                    <a href="{{ $item['url'] }}" class="px-row-link">
                                                        <strong>{{ $item['title'] }}</strong>
                                                    </a>
                                                @else
                                                    <strong>{{ $item['title'] }}</strong>
                                                @endif

                                                @if (! empty($item['notes']))
                                                    <p class="px-caption m-0">{{ $item['notes'] }}</p>
                                                @endif

                                                @if ($item['is_partner'] && empty($item['is_shared']))
                                                    <span class="px-partner-pill">
                                                        <img src="{{ $item['owner_avatar'] }}" alt="{{ $item['owner_name'] }}" width="20" height="20">
                                                        <span>{{ $item['owner_name'] }}</span>
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($item['source'] === 'event' && ($item['can_edit'] ?? ! $item['is_partner']))
                                                <div class="px-actions-split flex-shrink-0">
                                                    <x-px.button :href="$item['url']" variant="ghost">
                                                        Edit
                                                    </x-px.button>
                                                    <x-px.button
                                                        id="btn-del-event-{{ $item['id'] }}"
                                                        variant="danger"
                                                        icon="trash"
                                                        class="px-action-danger"
                                                        data-px-modal-open="del-event-{{ $item['id'] }}"
                                                        aria-label="Hapus {{ $item['title'] }}"
                                                    >
                                                        Hapus
                                                    </x-px.button>
                                                </div>

                                                <x-px.modal id="del-event-{{ $item['id'] }}" title="Hapus agenda ini?">
                                                    @if (! empty($item['is_savings']))
                                                        <p class="m-0">Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan, tetapi target di Celengan tidak ikut terhapus.</p>
                                                    @elseif (! empty($item['is_shared']))
                                                        <p class="m-0">Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan.</p>
                                                    @else
                                                        <p class="m-0">Hapus agenda "{{ $item['title'] }}"?</p>
                                                    @endif
                                                    <x-slot:footer>
                                                        <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                                                        <form method="POST" action="{{ $item['delete_url'] }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <x-px.button type="submit" variant="danger" icon="trash">Hapus agenda</x-px.button>
                                                        </form>
                                                    </x-slot:footer>
                                                </x-px.modal>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-px.card>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
