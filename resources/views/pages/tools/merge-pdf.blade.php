<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="merge"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <x-px.dropzone
                id="px-merge-pdf-files"
                label="Pilih berkas PDF"
                accept="application/pdf,.pdf"
                :multiple="true"
                hint="Pilih 2 PDF atau lebih · Maks. 50 MB per berkas (300 halaman total)"
                add-label="Tambah berkas PDF"
            />

            {{-- Kotak peringatan non-blokir (>= 100 MB atau >= 150 halaman di HP) + konfirmasi lanjut --}}
            <div class="px-tool-warn-box" role="status" data-px-merge-warn hidden>
                <span data-px-merge-warn-text></span>
                <div class="d-flex flex-wrap gap-2" data-px-merge-warn-actions hidden>
                    <button type="button" class="px-btn px-btn--mint" data-px-merge-warn-confirm>
                        Lanjutkan
                    </button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-merge-warn-cancel>
                        Batal
                    </button>
                </div>
            </div>

            {{-- Kotak tawaran melewati PDF berpassword / rusak tanpa menggagalkan berkas lain --}}
            <div class="px-tool-skip-box" role="alert" data-px-merge-skip hidden>
                <div class="d-flex align-items-start gap-2 min-w-0 flex-grow-1">
                    <x-px.icon name="lock" :size="20" />
                    <div class="d-flex flex-column gap-1 min-w-0">
                        <strong class="px-prose m-0" data-px-merge-skip-title>PDF terkunci password</strong>
                        <span class="px-caption" data-px-merge-skip-text></span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="px-btn px-btn--lav" data-px-merge-skip-confirm>
                        Lewati berkas ini
                    </button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-merge-skip-cancel hidden>
                        Batalkan proses
                    </button>
                </div>
            </div>

            <div class="px-file-list" data-px-file-list></div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" data-px-merge-summary-wrap hidden>
                <span class="px-caption" data-px-merge-summary></span>
                <span class="px-caption" data-px-merge-min-hint hidden>
                    Pilih minimal 2 berkas PDF untuk digabung.
                </span>
            </div>
        </div>
    </x-slot:stepOne>

    <x-slot:stepTwo>
        <div class="d-flex flex-column gap-3">
            <x-px.input
                id="px-merge-output-name"
                name="output_name"
                label="Nama berkas hasil"
                placeholder="gabungan-20261227"
                hint="Ekstensi .pdf ditambahkan otomatis."
                data-px-output-name
            />

            <div class="px-savings-notice">
                <x-px.icon name="alert" :size="16" />
                <span>
                    Catatan: Penanda (bookmark), tautan internal, dan formulir interaktif dari berkas asal tidak ikut terbawa.
                </span>
            </div>
        </div>
    </x-slot:stepTwo>
</x-px.tool-layout>
