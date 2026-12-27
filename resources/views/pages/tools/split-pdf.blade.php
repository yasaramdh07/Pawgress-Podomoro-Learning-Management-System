<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="split"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <x-px.dropzone
                id="px-split-pdf-file"
                label="Pilih berkas PDF"
                accept="application/pdf,.pdf"
                :multiple="false"
                hint="1 berkas PDF · Maks. 50 MB dan 300 halaman"
                add-label="Ganti berkas PDF"
            />

            {{-- Peringatan halaman >= 150 di HP --}}
            <div class="px-tool-warn-box" role="status" data-px-split-warn hidden>
                <span data-px-split-warn-text></span>
            </div>

            {{-- Kartu berkas PDF terpilih --}}
            <div class="px-file-row" data-px-split-file-card hidden>
                <div class="px-file-row__lead">
                    <div class="px-file-row__thumb" data-px-split-thumb>PDF</div>
                    <div class="px-file-row__info">
                        <strong class="px-file-row__name" data-px-split-file-name></strong>
                        <span class="px-caption" data-px-split-file-meta></span>
                    </div>
                </div>
                <div class="px-file-row__controls">
                    <button
                        type="button"
                        class="px-file-row__btn px-file-row__btn--danger"
                        aria-label="Hapus berkas PDF terpilih"
                        data-px-split-remove
                    >
                        <x-px.icon name="trash" :size="16" />
                    </button>
                </div>
            </div>
        </div>
    </x-slot:stepOne>

    <x-slot:stepTwo>
        <div class="d-flex flex-column gap-3">
            {{-- Pemilih mode pemisahan --}}
            <div class="px-field">
                <span class="px-label">Cara memisah</span>
                <div class="px-chips" role="group" aria-label="Mode pemisahan PDF" data-px-opt-group="mode">
                    <x-px.chip :active="true" data-px-opt-val="ranges">Rentang</x-px.chip>
                    <x-px.chip data-px-opt-val="every_n">Setiap N</x-px.chip>
                    <x-px.chip data-px-opt-val="per_page">Satu per halaman</x-px.chip>
                </div>
            </div>

            {{-- Panel mode Rentang --}}
            <div data-px-split-panel="ranges">
                <x-px.input
                    id="px-split-range-input"
                    name="page_ranges"
                    label="Rentang halaman"
                    placeholder="Contoh: 1-3, 5, 8-10"
                    hint="Pisahkan tiap bagian dengan koma. Satu rentang menjadi satu berkas PDF."
                    autocomplete="off"
                    data-px-split-range-input
                />
            </div>

            {{-- Panel mode Setiap N halaman --}}
            <div data-px-split-panel="every_n" hidden>
                <x-px.input
                    id="px-split-every-n-input"
                    name="every_n"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="300"
                    value="2"
                    label="Jumlah halaman per berkas (N)"
                    hint="Sisa halaman terakhir akan tetap menjadi satu berkas sendiri."
                    data-px-split-every-n
                />
            </div>

            {{-- Panel mode Satu per halaman --}}
            <div data-px-split-panel="per_page" hidden>
                <p class="px-caption m-0">
                    Setiap halaman di dalam PDF ini akan dipecah menjadi satu berkas PDF tersendiri.
                </p>
            </div>

            {{-- Pesan galat langsung di bawah kolom rentang / angka N --}}
            <div class="px-error" role="alert" data-px-split-plan-error hidden>
                <x-px.icon name="alert" :size="16" />
                <span data-px-split-plan-error-text></span>
            </div>

            {{-- Awalan nama berkas hasil --}}
            <x-px.input
                id="px-split-base-name"
                name="base_name"
                label="Awalan nama berkas hasil"
                placeholder="dokumen"
                hint="Hasil akan dinamai <awalan>-bagian-1.pdf dan seterusnya."
                autocomplete="off"
                data-px-split-base-name
            />

            {{-- Daftar pratinjau berkas hasil langsung --}}
            <div class="px-field" data-px-split-preview-wrap hidden>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="px-label">Pratinjau berkas hasil</span>
                    <span class="px-caption" data-px-split-preview-summary></span>
                </div>
                <div class="px-split-preview-list" data-px-split-preview-list></div>
            </div>

            <div class="px-savings-notice">
                <x-px.icon name="alert" :size="16" />
                <span>
                    Catatan: Penanda (bookmark), tautan internal, dan formulir interaktif dari berkas asal tidak ikut terbawa.
                </span>
            </div>
        </div>
    </x-slot:stepTwo>
</x-px.tool-layout>
