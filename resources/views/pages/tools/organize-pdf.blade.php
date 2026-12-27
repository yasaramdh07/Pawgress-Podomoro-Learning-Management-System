<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="pages"
    :hide-step-two="true"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <x-px.dropzone
                id="px-organize-pdf-file"
                label="Pilih berkas PDF"
                accept="application/pdf,.pdf"
                :multiple="false"
                hint="1 berkas PDF · Maks. 50 MB dan 300 halaman"
                add-label="Ganti berkas PDF"
            />

            {{-- Peringatan halaman >= 150 di HP --}}
            <div class="px-tool-warn-box" role="status" data-px-org-warn hidden>
                <span data-px-org-warn-text></span>
            </div>

            {{-- Area kerja susunan halaman setelah PDF dimuat --}}
            <div class="d-flex flex-column gap-3" data-px-org-workspace hidden>
                <div class="px-file-row">
                    <div class="px-file-row__lead">
                        <div class="px-file-row__thumb">PDF</div>
                        <div class="px-file-row__info">
                            <strong class="px-file-row__name" data-px-org-file-name></strong>
                            <span class="px-caption" data-px-org-status></span>
                        </div>
                    </div>
                    <div class="px-file-row__controls">
                        <button
                            type="button"
                            class="px-file-row__btn px-file-row__btn--danger"
                            aria-label="Tutup berkas PDF"
                            data-px-org-close-file
                        >
                            <x-px.icon name="trash" :size="16" />
                        </button>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="px-btn px-btn--ghost" data-px-org-select-all>
                            <x-px.icon name="check" :size="16" />
                            <span>Pilih semua</span>
                        </button>
                        <button type="button" class="px-btn px-btn--ghost" data-px-org-clear-select disabled>
                            <span>Kosongkan</span>
                        </button>
                    </div>
                    <span class="px-caption">
                        Ketuk kartu untuk memilih · Tombol panah untuk geser urutan
                    </span>
                </div>

                <x-px.input
                    id="px-org-base-name"
                    name="base_name"
                    label="Awalan nama berkas hasil"
                    placeholder="dokumen"
                    hint="Menghasilkan <awalan>-tersusun.pdf atau <awalan>-pilihan.pdf."
                    autocomplete="off"
                    data-px-org-base-name
                />

                {{-- Kisi thumbnail halaman malas (2 / 3 / 4 / 6 kolom) --}}
                <div
                    class="px-page-grid"
                    role="list"
                    aria-label="Kisi halaman PDF"
                    data-px-org-grid
                ></div>
            </div>
        </div>
    </x-slot:stepOne>

    <x-slot:bottomBar>
        <div class="px-org-bar">
            <div class="px-org-bar__tools" role="toolbar" aria-label="Aksi halaman terpilih">
                <button
                    type="button"
                    class="px-org-bar__tool-btn"
                    aria-label="Putar kiri 90 derajat"
                    data-px-org-rot-left
                    disabled
                >
                    <x-px.icon name="rotate-left" :size="16" />
                    <span>Putar kiri</span>
                </button>

                <button
                    type="button"
                    class="px-org-bar__tool-btn"
                    aria-label="Putar kanan 90 derajat"
                    data-px-org-rot-right
                    disabled
                >
                    <x-px.icon name="rotate-right" :size="16" />
                    <span>Putar kanan</span>
                </button>

                <button
                    type="button"
                    class="px-org-bar__tool-btn px-org-bar__tool-btn--danger"
                    aria-label="Hapus halaman terpilih"
                    data-px-org-delete
                    disabled
                >
                    <x-px.icon name="trash" :size="16" />
                    <span>Hapus</span>
                </button>

                <button
                    type="button"
                    class="px-org-bar__tool-btn"
                    aria-label="Urungkan perubahan terakhir"
                    data-px-org-undo
                    disabled
                >
                    <x-px.icon name="undo" :size="16" />
                    <span data-px-org-undo-label>Urungkan</span>
                </button>
            </div>

            <div class="px-org-bar__outputs">
                <x-px.button
                    type="button"
                    icon="pages"
                    class="w-100"
                    data-px-org-save-all
                    disabled
                >
                    Simpan susunan
                </x-px.button>

                <x-px.button
                    type="button"
                    variant="lav"
                    icon="download"
                    class="w-100"
                    data-px-org-extract
                    disabled
                >
                    Ambil terpilih
                </x-px.button>
            </div>
        </div>
    </x-slot:bottomBar>
</x-px.tool-layout>
