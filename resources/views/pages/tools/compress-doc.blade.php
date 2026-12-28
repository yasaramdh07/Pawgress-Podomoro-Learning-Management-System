<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="compress-doc"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <p class="px-prose m-0">
                Kecilkan PDF, PPT, Word, dan Excel supaya muat di batas ukuran tugas.
            </p>

            <x-px.dropzone
                id="px-compress-doc-files"
                label="Pilih berkas dokumen"
                accept=".pdf,.pptx,.docx,.xlsx,application/pdf,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                :multiple="true"
                hint="PDF, PPTX, DOCX, atau XLSX · Maks. 10 berkas (50 MB per berkas)"
                add-label="Tambah dokumen"
            />

            {{-- Peringatan total ukuran >= 100 MB atau PDF >= 150 halaman di HP --}}
            <div class="px-tool-warn-box" role="status" data-px-cdoc-warn hidden>
                <span data-px-cdoc-warn-text></span>
                <div class="d-flex flex-wrap gap-2" data-px-cdoc-warn-actions hidden>
                    <button type="button" class="px-btn px-btn--mint" data-px-cdoc-warn-confirm>Lanjutkan</button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-cdoc-warn-cancel>Batal</button>
                </div>
            </div>

            <div class="px-file-list" data-px-cdoc-file-list></div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" data-px-cdoc-summary-wrap hidden>
                <span class="px-caption" data-px-cdoc-summary></span>
            </div>

            <span class="px-caption">
                Untuk foto, pakai <a href="{{ route('tools.image-tools') }}" class="px-tool-cross-link">Alat Gambar</a>.
            </span>
        </div>
    </x-slot:stepOne>

    <x-slot:stepTwo>
        <div class="d-flex flex-column gap-4">
            {{-- 2.1 Pemilih target ukuran --}}
            <div class="px-field">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="px-label" id="px-cdoc-target-label">
                        <x-px.icon name="target-size" :size="16" />
                        <span>Maksimal ukuran</span>
                    </span>
                    <button type="button" class="px-btn px-btn--ghost py-1 px-2" data-px-target-clear hidden>
                        Hapus target
                    </button>
                </div>

                <div
                    class="px-chips"
                    role="radiogroup"
                    aria-labelledby="px-cdoc-target-label"
                    data-px-target-group
                >
                    <button type="button" role="radio" aria-checked="false" class="px-chip" data-px-target-chip="1">
                        <span>1 MB</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" class="px-chip" data-px-target-chip="2">
                        <span>2 MB</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" class="px-chip" data-px-target-chip="5">
                        <span>5 MB</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" class="px-chip" data-px-target-chip="10">
                        <span>10 MB</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" class="px-chip" data-px-target-chip="custom">
                        <span>Lain</span>
                    </button>
                </div>

                <div class="px-target-custom-wrap mt-1" data-px-target-custom-wrap hidden>
                    <label for="px-cdoc-custom-mb" class="visually-hidden">Target ukuran kustom dalam MB</label>
                    <input
                        id="px-cdoc-custom-mb"
                        type="text"
                        inputmode="decimal"
                        class="px-input"
                        placeholder="3,5"
                        autocomplete="off"
                        data-px-target-custom-input
                    >
                    <strong class="px-prose m-0">MB</strong>
                </div>

                <div class="px-error" role="alert" data-px-target-error hidden>
                    <x-px.icon name="alert" :size="16" />
                    <span data-px-target-error-text></span>
                </div>

                <span class="px-hint">Kosongkan bila ingin memilih tingkat sendiri.</span>
            </div>

            {{-- 2.2 Pemilih tingkat kompres --}}
            <div class="px-field px-level-group-wrap" data-px-level-wrap>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="px-label" id="px-cdoc-level-label">Tingkat kompres</span>
                    <x-px.badge variant="info" data-px-level-auto-badge hidden>Dipilih otomatis</x-px.badge>
                </div>

                <div
                    class="px-level-cards"
                    role="radiogroup"
                    aria-labelledby="px-cdoc-level-label"
                    data-px-level-group
                >
                    <button
                        type="button"
                        role="radio"
                        aria-checked="true"
                        class="px-level-card is-active"
                        data-px-level-card="balanced"
                    >
                        <strong class="px-level-card__title">Seimbang</strong>
                        <span class="px-level-card__desc">Kualitas masih bagus</span>
                    </button>

                    <button
                        type="button"
                        role="radio"
                        aria-checked="false"
                        class="px-level-card"
                        data-px-level-card="compact"
                    >
                        <strong class="px-level-card__title">Hemat</strong>
                        <span class="px-level-card__desc">Lebih kecil, sedikit turun</span>
                    </button>

                    <button
                        type="button"
                        role="radio"
                        aria-checked="false"
                        class="px-level-card"
                        data-px-level-card="extreme"
                    >
                        <strong class="px-level-card__title">Sangat hemat</strong>
                        <span class="px-level-card__desc">Paling kecil, bisa agak buram</span>
                    </button>
                </div>
            </div>

            {{-- 2.3 Opsi khusus PDF --}}
            <div class="d-flex flex-column gap-2" data-px-pdf-options-wrap>
                <p class="px-caption m-0">
                    Cara bawaan hanya mengecilkan gambar di dalam PDF, jadi teks tetap utuh.
                </p>

                <label class="px-check" for="px-cdoc-allow-raster">
                    <input
                        id="px-cdoc-allow-raster"
                        type="checkbox"
                        aria-describedby="px-cdoc-allow-raster-desc"
                        data-px-allow-raster
                    >
                    <span>Boleh jadikan gambar jika perlu</span>
                </label>

                <span id="px-cdoc-allow-raster-desc" class="px-hint">
                    Hasil lebih kecil, tetapi teks PDF tidak bisa dipilih atau dicari lagi.
                </span>

                <div class="px-tool-warn-box" role="status" data-px-raster-banner hidden>
                    <div class="d-flex align-items-start gap-2 min-w-0">
                        <x-px.icon name="alert" :size="16" />
                        <span>Mode jadikan gambar dapat dipakai pada PDF ini. Teks tidak bisa dipilih lagi.</span>
                    </div>
                </div>
            </div>
        </div>
    </x-slot:stepTwo>

    <x-slot:stepThree>
        <div class="d-flex flex-column gap-3">
            {{-- 2.7 Panel progres dua tingkat (percobaan & item) --}}
            <div class="px-progress-panel" data-px-cdoc-progress hidden>
                <div class="d-flex align-items-center gap-3">
                    <x-px.wabul mood="focus" :size="48" />

                    <div class="d-flex flex-column gap-1 flex-grow-1 min-w-0">
                        <x-px.progress :value="0" :max="100" label="Progres kompres dokumen" data-px-cdoc-progress-bar />
                        <strong
                            class="px-prose m-0"
                            role="status"
                            aria-live="polite"
                            data-px-cdoc-progress-attempt
                        >
                            Menyiapkan kompresi...
                        </strong>
                        <span class="px-caption" data-px-cdoc-progress-item></span>
                    </div>

                    <button
                        type="button"
                        class="px-btn px-btn--ghost flex-shrink-0"
                        data-px-cdoc-cancel
                    >
                        Batal
                    </button>
                </div>
            </div>

            {{-- Ringkasan batch + Unduh semua (ZIP) --}}
            <div class="px-doc-batch-head" role="status" aria-live="polite" data-px-cdoc-batch-head hidden>
                <div class="d-flex align-items-start gap-3">
                    <div data-px-cdoc-batch-wabul>
                        <x-px.wabul mood="excited" :size="48" />
                    </div>
                    <div class="d-flex flex-column gap-1 min-w-0">
                        <strong class="px-section-title m-0" data-px-cdoc-batch-title>Selesai!</strong>
                        <p class="px-prose m-0" data-px-cdoc-batch-desc></p>
                        <span class="px-caption">Berkas hanya ada di perangkatmu. Berkas asli tidak pernah diubah.</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="px-btn" data-px-cdoc-zip-btn hidden>
                        <x-px.icon name="download" :size="16" />
                        <span>Unduh semua (ZIP)</span>
                    </button>

                    <button type="button" class="px-btn px-btn--ghost" data-px-cdoc-reset-btn>
                        <x-px.icon name="undo" :size="16" />
                        <span>Proses lagi</span>
                    </button>
                </div>
            </div>

            {{-- Daftar kartu hasil per berkas (desain-fase5b.md 2.6) --}}
            <div
                class="px-doc-results"
                data-px-cdoc-results
                data-px-split-url="{{ route('tools.split-pdf') }}"
                hidden
            ></div>

            <p class="px-caption m-0" data-px-cdoc-placeholder>
                Hasil kompres tiap dokumen akan tampil di sini.
            </p>
        </div>
    </x-slot:stepThree>
</x-px.tool-layout>
