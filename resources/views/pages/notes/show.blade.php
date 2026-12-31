<x-layouts.app :title="$note->material">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <x-px.button :href="route('notes.index')" variant="ghost" icon="arrow-left">Kembali ke catatan</x-px.button>

            @if ($canEdit)
                <div class="px-actions-split">
                    <button
                        id="btn-wabul-rapihin"
                        type="button"
                        class="px-btn px-btn--lav"
                        data-px-modal-open="wabul-tidy-modal"
                    >
                        <img src="/assets/brand/logo-icon.svg" alt="" width="16" height="16" class="px-pixel" aria-hidden="true">
                        <span>Wabul Rapihin</span>
                    </button>
                    <x-px.button :href="route('notes.edit', $note)" variant="lav">Edit</x-px.button>
                    <x-px.button
                        id="btn-delete-note"
                        variant="danger"
                        icon="trash"
                        class="px-action-danger"
                        data-px-modal-open="delete-note-modal"
                    >
                        Hapus
                    </x-px.button>
                </div>
            @endif
        </div>

        {{-- Area baca bersih dengan latar --panel polos --}}
        <article class="px-note-reading">
            <header class="d-flex flex-column gap-2 pb-3 mb-3" style="border-bottom: 2px solid var(--panel-2);">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-px.badge variant="info" icon="book">{{ $note->subject }}</x-px.badge>

                    @if ($note->is_private)
                        <x-px.badge variant="private">Privat</x-px.badge>
                    @endif

                    @if ($note->session)
                        <x-px.badge variant="done" icon="clock">
                            Sesi {{ $note->session->actualFocusMinutes() }}m
                        </x-px.badge>
                    @endif
                </div>

                <h2 class="px-page-title">{{ $note->material }}</h2>

                <div class="px-caption">
                    Ditulis oleh {{ $note->user->name }} · {{ jkt($note->created_at)->locale('id')->translatedFormat('l, j M Y H:i') }} WIB
                </div>

                <div class="d-flex align-items-center gap-3 pt-1">
                    <div class="flex-grow-1" style="max-width: 280px;">
                        <x-px.progress :value="$note->progress_percent" variant="mint" label="Progres materi" />
                    </div>
                    <span class="px-caption">{{ $note->progress_percent }}%</span>
                </div>
            </header>

            <div class="px-prose px-note-content">{{ $note->content }}</div>
        </article>

        @if ($canEdit && $latestVersion)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <form method="POST" action="{{ route('notes.versions.restore', [$note, $latestVersion]) }}">
                    @csrf
                    <button type="submit" class="px-restore-link">Kembalikan versi sebelumnya</button>
                </form>
                <span class="px-caption">
                    {{ $versionsCount }} versi tersimpan · terakhir {{ jkt($latestVersion->created_at)->locale('id')->translatedFormat('j M, H:i') }} WIB
                </span>
            </div>
        @endif
    </div>

    @if ($canEdit)
        @include('pages.notes._tidy_modal', ['note' => $note, 'context' => 'detail'])
        <x-px.modal id="delete-note-modal" title="Hapus catatan ini?">
            <p class="m-0">Hapus catatan "{{ $note->material }}"? Catatan yang dihapus tidak bisa dikembalikan.</p>

            <x-slot:footer>
                <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                <form method="POST" action="{{ route('notes.destroy', $note) }}">
                    @csrf
                    @method('DELETE')
                    <x-px.button type="submit" variant="danger" icon="trash">Hapus catatan</x-px.button>
                </form>
            </x-slot:footer>
        </x-px.modal>
    @endif
</x-layouts.app>
