<x-layouts.app title="Musik YouTube">
    <div class="d-flex flex-column gap-4" data-px-music-page>
        {{-- Tambah musik atau playlist YouTube --}}
        <x-px.card title="Tambah Musik YouTube">
            <form method="POST" action="{{ route('music.store') }}" class="d-flex flex-column gap-3">
                @csrf

                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <x-px.input
                            name="title"
                            label="Judul lagu atau playlist"
                            placeholder="Contoh: Lofi Beats Belajar"
                            maxlength="120"
                            required
                        />
                    </div>

                    <div class="col-12 col-md-7">
                        <x-px.input
                            name="youtube_url"
                            type="url"
                            label="Link YouTube (video atau playlist)"
                            placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/..."
                            maxlength="500"
                            hint="Mendukung youtube.com/watch, youtu.be, dan parameter list untuk playlist."
                            required
                        />
                    </div>
                </div>

                <div>
                    <x-px.button type="submit" icon="plus">Tambah musik</x-px.button>
                </div>
            </form>
        </x-px.card>

        {{-- Daftar musik milik pengguna --}}
        <x-px.card title="Daftar Musikmu">
            @if ($tracks->isEmpty())
                <div class="px-empty py-3">
                    <x-px.wabul mood="happy" :size="96" />
                    <p class="px-prose m-0">Belum ada musik YouTube tersimpan. Tambah satu untuk menemani sesi fokusmu.</p>
                </div>
            @else
                <ul class="px-dash-list">
                    @foreach ($tracks as $index => $track)
                        <li class="px-dash-row flex-wrap" data-px-music-row data-track-id="{{ $track->id }}">
                            <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                <button
                                    type="button"
                                    class="px-btn"
                                    data-px-music-play-track
                                    data-track-id="{{ $track->id }}"
                                    data-track-title="{{ $track->title }}"
                                    data-track-yt-id="{{ $track->youtube_id }}"
                                    data-track-kind="{{ $track->kind }}"
                                >
                                    <x-px.icon name="play" :size="16" />
                                    <span>Putar</span>
                                </button>

                                <div class="d-flex flex-column min-w-0">
                                    <strong class="text-truncate">{{ $track->title }}</strong>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <x-px.badge :variant="$track->kind === \App\Models\MusicTrack::KIND_PLAYLIST ? 'new' : 'info'" icon="music">
                                            {{ $track->kindLabel() }}
                                        </x-px.badge>
                                        <span class="px-caption text-truncate">{{ $track->youtube_id }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="px-actions-split flex-shrink-0">
                                <form method="POST" action="{{ route('music.move', $track) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <x-px.button
                                        type="submit"
                                        variant="ghost"
                                        :disabled="$index === 0"
                                        aria-label="Naikkan urutan {{ $track->title }}"
                                    >
                                        Naik
                                    </x-px.button>
                                </form>

                                <form method="POST" action="{{ route('music.move', $track) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <x-px.button
                                        type="submit"
                                        variant="ghost"
                                        :disabled="$index === $tracks->count() - 1"
                                        aria-label="Turunkan urutan {{ $track->title }}"
                                    >
                                        Turun
                                    </x-px.button>
                                </form>

                                <x-px.button
                                    id="btn-edit-track-{{ $track->id }}"
                                    variant="lav"
                                    data-px-modal-open="edit-track-{{ $track->id }}"
                                >
                                    Ubah judul
                                </x-px.button>

                                <x-px.button
                                    id="btn-del-track-{{ $track->id }}"
                                    variant="danger"
                                    icon="trash"
                                    class="px-action-danger"
                                    data-px-modal-open="del-track-{{ $track->id }}"
                                    aria-label="Hapus {{ $track->title }}"
                                >
                                    Hapus
                                </x-px.button>
                            </div>

                            <x-px.modal id="edit-track-{{ $track->id }}" title="Ubah judul musik">
                                <form method="POST" action="{{ route('music.update', $track) }}" class="d-flex flex-column gap-3">
                                    @csrf
                                    @method('PATCH')

                                    <x-px.input
                                        name="title"
                                        :id="'edit-track-title-' . $track->id"
                                        label="Judul musik"
                                        :value="$track->title"
                                        maxlength="120"
                                        data-px-modal-focus
                                        required
                                    />

                                    <div class="d-flex flex-wrap justify-content-end gap-2">
                                        <x-px.button variant="ghost" data-px-modal-close>Batal</x-px.button>
                                        <x-px.button type="submit" icon="check">Simpan judul</x-px.button>
                                    </div>
                                </form>
                            </x-px.modal>

                            <x-px.modal id="del-track-{{ $track->id }}" title="Hapus musik ini?">
                                <p class="m-0">Hapus "{{ $track->title }}" dari daftar musikmu?</p>
                                <x-slot:footer>
                                    <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                                    <form method="POST" action="{{ route('music.destroy', $track) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-px.button type="submit" variant="danger" icon="trash">Hapus musik</x-px.button>
                                    </form>
                                </x-slot:footer>
                            </x-px.modal>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-px.card>

        <p class="px-caption m-0">
            Catatan: Musik baru mulai setelah kamu menekan tombol Putar dan tetap berjalan saat berpindah halaman. Di HP, musik sering berhenti saat layar mati atau tab di-background.
        </p>
    </div>
</x-layouts.app>
