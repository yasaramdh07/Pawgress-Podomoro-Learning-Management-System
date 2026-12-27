<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="pdf-image"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <x-px.dropzone
                id="px-pdf-to-image-file"
                label="Pilih berkas PDF"
                accept="application/pdf,.pdf"
                :multiple="false"
                hint="1 berkas PDF · Maks. 50 MB dan 300 halaman"
                add-label="Ganti berkas PDF"
            />

            <div class="px-tool-warn-box" role="status" data-px-pti-warn hidden>
                <span data-px-pti-warn-text></span>
                <div class="d-flex flex-wrap gap-2" data-px-pti-warn-actions hidden>
                    <button type="button" class="px-btn px-btn--mint" data-px-pti-warn-confirm>Lanjutkan</button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-pti-warn-cancel>Batal</button>
                </div>
            </div>

            <div class="px-file-row" data-px-pti-file-card hidden>
                <div class="px-file-row__lead">
                    <div class="px-file-row__thumb" data-px-pti-thumb>PDF</div>
                    <div class="px-file-row__info">
                        <strong class="px-file-row__name" data-px-pti-file-name></strong>
                        <span class="px-caption" data-px-pti-file-meta></span>
                    </div>
                </div>
                <div class="px-file-row__controls">
                    <button
                        type="button"
                        class="px-file-row__btn px-file-row__btn--danger"
                        aria-label="Hapus berkas PDF terpilih"
                        data-px-pti-remove
                    >
                        <x-px.icon name="trash" :size="16" />
                    </button>
                </div>
            </div>
        </div>
    </x-slot:stepOne>

    <x-slot:stepTwo>
        <div class="d-flex flex-column gap-3">
            {{-- Pilih halaman --}}
            <div class="px-field">
                <span class="px-label">Halaman</span>
                <div class="px-chips" role="group" aria-label="Pilih halaman yang diubah" data-px-opt-group="pageMode">
                    <x-px.chip :active="true" data-px-opt-val="all">Semua</x-px.chip>
                    <x-px.chip data-px-opt-val="range">Rentang</x-px.chip>
                    <x-px.chip data-px-opt-val="manual">Pilih manual</x-px.chip>
                </div>
            </div>

            <div data-px-pti-panel="range" hidden>
                <x-px.input
                    id="px-pti-range-input"
                    name="page_ranges"
                    label="Rentang halaman"
                    placeholder="Contoh: 1-3, 5, 8-10"
                    autocomplete="off"
                    data-px-pti-range-input
                />
            </div>

            <div data-px-pti-panel="manual" hidden>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="px-btn px-btn--ghost" data-px-pti-select-all>
                            <x-px.icon name="check" :size="16" />
                            <span>Pilih semua</span>
                        </button>
                        <button type="button" class="px-btn px-btn--ghost" data-px-pti-clear-select>
                            <span>Kosongkan</span>
                        </button>
                    </div>
                    <span class="px-caption" data-px-pti-manual-count>0 dipilih</span>
                </div>
                <div class="px-pti-grid-wrap">
                    <div class="px-page-grid" role="list" aria-label="Kisi halaman PDF" data-px-pti-grid></div>
                </div>
            </div>

            <div class="px-error" role="alert" data-px-pti-plan-error hidden>
                <x-px.icon name="alert" :size="16" />
                <span data-px-pti-plan-error-text></span>
            </div>

            {{-- Format --}}
            <div class="px-field">
                <span class="px-label">Format gambar</span>
                <div class="px-chips" role="group" aria-label="Format gambar" data-px-opt-group="format">
                    <x-px.chip :active="true" data-px-opt-val="jpg">JPG</x-px.chip>
                    <x-px.chip data-px-opt-val="png">PNG</x-px.chip>
                </div>
            </div>

            {{-- Ketajaman --}}
            <div class="px-field">
                <span class="px-label">Ketajaman</span>
                <div class="px-chips" role="group" aria-label="Ketajaman gambar" data-px-opt-group="sharpness">
                    <x-px.chip data-px-opt-val="light">Ringan (1x)</x-px.chip>
                    <x-px.chip :active="true" data-px-opt-val="normal">Normal (2x)</x-px.chip>
                    <x-px.chip data-px-opt-val="sharp">Tajam (3x)</x-px.chip>
                </div>
                <span class="px-hint" data-px-pti-estimate>Perkiraan ukuran halaman pertama muncul setelah PDF dipilih.</span>
            </div>

            <div data-px-pti-quality-wrap>
                <x-px.slider
                    id="px-pti-quality"
                    name="quality"
                    label="Kualitas JPG"
                    :min="40"
                    :max="100"
                    :step="5"
                    :value="85"
                />
            </div>

            <x-px.input
                id="px-pti-base-name"
                name="base_name"
                label="Awalan nama berkas hasil"
                placeholder="dokumen"
                hint="Hasil dinamai awalan-halaman-001.jpg dan seterusnya."
                autocomplete="off"
                data-px-pti-base-name
            />

            <div class="px-caption" data-px-pti-output-summary></div>
        </div>
    </x-slot:stepTwo>

    <x-slot:resultExtra>
        <ul class="px-caption m-0 ps-3 d-flex flex-column gap-1" data-px-pti-notes hidden></ul>
    </x-slot:resultExtra>
</x-px.tool-layout>
