<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="image-pdf"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <x-px.dropzone
                id="px-image-to-pdf-files"
                label="Pilih berkas gambar"
                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                :multiple="true"
                :camera="true"
                hint="JPG, PNG, atau WebP · Maks. 40 gambar (50 MB/berkas)"
                add-label="Tambah gambar"
            />

            {{-- Kotak peringatan ukuran total >= 100 MB --}}
            <div class="px-tool-warn-box" role="status" data-px-imgpdf-warn hidden>
                <span data-px-imgpdf-warn-text></span>
                <div class="d-flex flex-wrap gap-2" data-px-imgpdf-warn-actions hidden>
                    <button type="button" class="px-btn px-btn--mint" data-px-imgpdf-warn-confirm>
                        Lanjutkan
                    </button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-imgpdf-warn-cancel>
                        Batal
                    </button>
                </div>
            </div>

            {{-- Kotak tawaran melewati gambar yang gagal dibaca (mis. HEIC / rusak) --}}
            <div class="px-tool-skip-box" role="alert" data-px-imgpdf-skip hidden>
                <div class="d-flex align-items-start gap-2 min-w-0 flex-grow-1">
                    <x-px.icon name="alert" :size="20" />
                    <div class="d-flex flex-column gap-1 min-w-0">
                        <strong class="px-prose m-0" data-px-imgpdf-skip-title>Gambar tidak bisa dibaca</strong>
                        <span class="px-caption" data-px-imgpdf-skip-text></span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="px-btn px-btn--lav" data-px-imgpdf-skip-confirm>
                        Lewati gambar ini
                    </button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-imgpdf-skip-cancel hidden>
                        Batalkan proses
                    </button>
                </div>
            </div>

            <div class="px-file-list" data-px-file-list></div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" data-px-imgpdf-summary-wrap hidden>
                <span class="px-caption" data-px-imgpdf-summary></span>
                <span class="px-caption">Orientasi foto kamera (EXIF) disesuaikan otomatis.</span>
            </div>
        </div>
    </x-slot:stepOne>

    <x-slot:stepTwo>
        <div class="d-flex flex-column gap-3">
            {{-- Ukuran halaman --}}
            <div class="px-field">
                <span class="px-label">Ukuran halaman</span>
                <div class="px-chips" role="group" aria-label="Ukuran halaman PDF" data-px-opt-group="pageSize">
                    <x-px.chip :active="true" data-px-opt-val="a4">A4</x-px.chip>
                    <x-px.chip data-px-opt-val="letter">Letter</x-px.chip>
                    <x-px.chip data-px-opt-val="fit">Sesuai gambar</x-px.chip>
                </div>
            </div>

            {{-- Orientasi --}}
            <div class="px-field" data-px-orientation-field>
                <span class="px-label">Orientasi</span>
                <div class="px-chips" role="group" aria-label="Orientasi halaman PDF" data-px-opt-group="orientation">
                    <x-px.chip :active="true" data-px-opt-val="auto">Otomatis</x-px.chip>
                    <x-px.chip data-px-opt-val="portrait">Potret</x-px.chip>
                    <x-px.chip data-px-opt-val="landscape">Lanskap</x-px.chip>
                </div>
                <span class="px-hint" data-px-orientation-hint>
                    Otomatis mengikuti rasio tiap gambar.
                </span>
            </div>

            {{-- Margin --}}
            <div class="px-field">
                <span class="px-label">Margin</span>
                <div class="px-chips" role="group" aria-label="Margin halaman PDF" data-px-opt-group="margin">
                    <x-px.chip data-px-opt-val="none">Tanpa</x-px.chip>
                    <x-px.chip :active="true" data-px-opt-val="small">Kecil</x-px.chip>
                    <x-px.chip data-px-opt-val="medium">Sedang</x-px.chip>
                </div>
            </div>

            {{-- Kualitas --}}
            <div class="px-field">
                <span class="px-label">Kualitas</span>
                <div class="px-chips" role="group" aria-label="Kualitas gambar di PDF" data-px-opt-group="quality">
                    <x-px.chip :active="true" data-px-opt-val="original">Asli</x-px.chip>
                    <x-px.chip data-px-opt-val="compact">Hemat</x-px.chip>
                </div>
                <span class="px-hint" data-px-quality-hint>
                    Asli mempertahankan detail penuh; Hemat memperkecil ukuran PDF (latar putih untuk PNG transparan).
                </span>
            </div>

            {{-- Pratinjau satu halaman contoh --}}
            <div class="px-field">
                <span class="px-label">Pratinjau halaman contoh</span>
                <div class="px-pdf-preview-stage" data-px-preview-stage>
                    <div class="px-pdf-preview-sheet" data-px-preview-sheet aria-hidden="true">
                        <div class="px-pdf-preview-sheet__inner" data-px-preview-inner>
                            <img
                                class="px-pdf-preview-sheet__img"
                                alt=""
                                data-px-preview-img
                                hidden
                            >
                            <div class="px-pdf-preview-sheet__placeholder" data-px-preview-placeholder></div>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-1 min-w-0">
                        <strong class="px-prose m-0" data-px-preview-title>A4 · Otomatis</strong>
                        <span class="px-caption" data-px-preview-meta>
                            Gambar diskalakan proporsional di tengah halaman.
                        </span>
                    </div>
                </div>
            </div>

            {{-- Nama berkas hasil --}}
            <x-px.input
                id="px-imgpdf-output-name"
                name="output_name"
                label="Nama berkas hasil"
                placeholder="gambar-20261227"
                hint="Satu gambar per halaman PDF."
                data-px-output-name
            />
        </div>
    </x-slot:stepTwo>
</x-px.tool-layout>
