@php
    $isLinkedToSavings = $event->isLinkedToSavings();
    $linkedSavingsGoal = $event->savingsGoal;
    $sharedChecked = $isLinkedToSavings ? true : (bool) old('is_shared', $event->is_shared);
    $sharedAvatars = [];
    if ($event->is_shared) {
        $sharedAvatars[] = $event->user->avatarUrl();
        if ($partner) {
            $sharedAvatars[] = $partner->avatarUrl();
        }
    }
    $displayConflicts = session('shared_conflicts', $conflicts ?? []);
@endphp

<x-layouts.app title="Ubah Agenda">
    <div class="d-flex flex-column gap-4">
        <div class="px-actions-split">
            <x-px.button :href="route('schedules.index', ['tab' => 'agenda'])" variant="ghost" icon="arrow-left">
                Kembali ke agenda
            </x-px.button>

            <x-px.button
                id="btn-del-event-edit-{{ $event->id }}"
                variant="danger"
                icon="trash"
                class="px-action-danger"
                data-px-modal-open="del-event-edit-{{ $event->id }}"
            >
                Hapus agenda
            </x-px.button>
        </div>

        @if (! empty($versionConflict))
            <div class="px-version-conflict-banner" role="alert">
                <div class="d-flex align-items-start gap-2 flex-grow-1" style="min-width: 0;">
                    <x-px.icon name="warning" :size="16" style="color: var(--coral);" />
                    <div>
                        <strong>Konflik perubahan</strong>
                        <p class="m-0">{{ $conflictMessage ?? 'Agenda ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.' }}</p>
                    </div>
                </div>
                <x-px.button :href="route('events.edit', $event)" variant="lav">
                    Muat ulang
                </x-px.button>
            </div>
        @endif

        <x-px.card title="Ubah Agenda">
            <form
                method="POST"
                action="{{ route('events.update', $event) }}"
                class="d-flex flex-column gap-3"
                data-px-shared-form
                data-px-was-private="{{ $event->is_private ? '1' : '0' }}"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="lock_version" value="{{ $event->lock_version }}">

                @if ($event->is_shared || $isLinkedToSavings)
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($event->is_shared)
                            <x-px.shared-badge :avatars="$sharedAvatars" />
                        @endif
                        @if ($isLinkedToSavings)
                            <x-px.badge variant="new" icon="coin">Celengan</x-px.badge>
                        @endif
                        <span class="px-caption">
                            Dibuat oleh {{ $event->user->name }}
                            @if ($event->updatedBy)
                                · Terakhir diubah oleh {{ $event->updatedBy->name }}
                            @endif
                        </span>
                    </div>
                @endif

                <div class="d-flex flex-column gap-1">
                    <x-px.input
                        name="title"
                        label="Judul agenda"
                        :value="$event->title"
                        :disabled="$isLinkedToSavings"
                        required
                    />
                    @if ($isLinkedToSavings)
                        @if ($linkedSavingsGoal)
                            <a href="{{ route('savings.show', $linkedSavingsGoal) }}" class="px-caption">
                                Ubah di Celengan
                            </a>
                        @else
                            <span class="px-caption">Ubah di Celengan</span>
                        @endif
                    @endif
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-4 d-flex flex-column gap-1">
                        <x-px.input
                            name="date"
                            type="date"
                            label="Tanggal (WIB)"
                            :value="$event->date->format('Y-m-d')"
                            :disabled="$isLinkedToSavings"
                            required
                        />
                        @if ($isLinkedToSavings)
                            @if ($linkedSavingsGoal)
                                <a href="{{ route('savings.show', $linkedSavingsGoal) }}" class="px-caption">
                                    Ubah di Celengan
                                </a>
                            @else
                                <span class="px-caption">Ubah di Celengan</span>
                            @endif
                        @endif
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <x-px.input
                            name="start_time"
                            type="time"
                            label="Mulai (opsional)"
                            :value="$event->start_time"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <x-px.input
                            name="end_time"
                            type="time"
                            label="Selesai (opsional)"
                            :value="$event->end_time"
                        />
                    </div>
                </div>

                @if (! empty($displayConflicts))
                    <div class="px-conflict-banner" role="status">
                        <div class="px-conflict-banner__head">
                            <x-px.icon name="warning" :size="16" />
                            <span>Peringatan bentrok</span>
                        </div>
                        @foreach ($displayConflicts as $conflictText)
                            <p class="px-caption m-0">{{ $conflictText }}</p>
                        @endforeach
                    </div>
                @endif

                <x-px.textarea
                    name="notes"
                    label="Catatan"
                    :value="$event->notes"
                    rows="3"
                />

                @if ($isLinkedToSavings)
                    <input type="hidden" name="is_shared" value="1">
                    <span class="px-hint">
                        Agenda ini terhubung ke target Celengan (selalu berdua). Jam dan catatan tetap bebas diubah di sini.
                    </span>
                @elseif (! $event->is_shared || $canUnshare)
                    <div class="d-flex flex-column gap-2">
                        <input type="hidden" name="is_shared" value="0">
                        <label class="px-check">
                            <input
                                type="checkbox"
                                name="is_shared"
                                value="1"
                                data-px-shared-toggle
                                @checked($sharedChecked)
                            >
                            <span>Agenda berdua</span>
                        </label>
                        <span class="px-hint">Pasangan bisa melihat dan mengedit agenda ini.</span>

                        <div
                            class="px-shared-notice"
                            data-px-shared-was-private-note
                            @if (! ($event->is_private && $sharedChecked)) hidden @endif
                        >
                            <x-px.icon name="lock" :size="16" />
                            <span>Agenda ini tadinya privat. Pasangan akan bisa melihatnya.</span>
                        </div>

                        <div class="d-flex flex-column gap-1">
                            <label class="px-check">
                                <input
                                    type="checkbox"
                                    name="is_private"
                                    value="1"
                                    data-px-private-checkbox
                                    @checked((bool) old('is_private', $event->is_private) && ! $sharedChecked)
                                    @disabled($sharedChecked)
                                >
                                <span>Agenda privat (tidak terlihat oleh pasangan)</span>
                            </label>
                            <span class="px-hint" data-px-shared-private-hint @if (! $sharedChecked) hidden @endif>
                                Agenda berdua otomatis tidak privat.
                            </span>
                        </div>
                    </div>
                @else
                    <input type="hidden" name="is_shared" value="1">
                    <span class="px-hint">
                        Agenda ini dibagikan oleh {{ $event->user->name }}. Hanya pembuat yang bisa menjadikannya pribadi lagi.
                    </span>
                @endif

                <div class="px-actions-split pt-2">
                    <x-px.button type="submit" icon="check">Simpan agenda</x-px.button>
                    <x-px.button :href="route('schedules.index', ['tab' => 'agenda'])" variant="ghost">Batal</x-px.button>

                    @if (! $isLinkedToSavings && $event->is_shared && $canUnshare)
                        <button
                            id="btn-unshare-event-{{ $event->id }}"
                            type="button"
                            class="px-restore-link px-action-danger"
                            data-px-modal-open="unshare-event-{{ $event->id }}"
                        >
                            Jadikan pribadi lagi
                        </button>
                    @endif
                </div>
            </form>
        </x-px.card>
    </div>

    @if (! $isLinkedToSavings && $event->is_shared && $canUnshare)
        <x-px.modal id="unshare-event-{{ $event->id }}" title="Jadikan pribadi lagi?">
            <p class="m-0">Agenda ini tidak akan tampil lagi di agenda pasangan.</p>
            <x-slot:footer>
                <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                <form method="POST" action="{{ route('events.unshare', $event) }}">
                    @csrf
                    <input type="hidden" name="lock_version" value="{{ $event->lock_version }}">
                    <x-px.button type="submit" variant="lav" icon="lock">Jadikan pribadi lagi</x-px.button>
                </form>
            </x-slot:footer>
        </x-px.modal>
    @endif

    <x-px.modal id="del-event-edit-{{ $event->id }}" title="Hapus agenda ini?">
        @if ($isLinkedToSavings)
            <p class="m-0">Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan, tetapi target di Celengan tidak ikut terhapus.</p>
        @elseif ($event->is_shared)
            <p class="m-0">Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan.</p>
        @else
            <p class="m-0">Hapus agenda "{{ $event->title }}"?</p>
        @endif
        <x-slot:footer>
            <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
            <form method="POST" action="{{ route('events.destroy', $event) }}">
                @csrf
                @method('DELETE')
                <x-px.button type="submit" variant="danger" icon="trash">Hapus agenda</x-px.button>
            </form>
        </x-slot:footer>
    </x-px.modal>
</x-layouts.app>
