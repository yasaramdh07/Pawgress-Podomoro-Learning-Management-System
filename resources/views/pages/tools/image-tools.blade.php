<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="compress"
    privacy-extra="Lokasi dan data kamera ikut terhapus."
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <div class="d-flex flex-column gap-3">
            <x-px.dropzone
                id="px-image-tools-files"
                label="Pilih berkas gambar"
                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                :multiple="true"
                hint="JPG, PNG, atau WebP · Maks. 40 gambar (50 MB/berkas)"
                add-label="Tambah gambar"
            />

            <div class="px-tool-warn-box" role="status" data-px-img-warn hidden>
                <span data-px-img-warn-text></span>
                <div class="d-flex flex-wrap gap-2" data-px-img-warn-actions hidden>
                    <button type="button" class="px-btn px-btn--mint" data-px-img-warn-confirm>Lanjutkan</button>
                    <button type="button" class="px-btn px-btn--ghost" data-px-img-warn-cancel>Batal</button>
                </div>
            </div>

            <div class="px-file-list" data-px-file-list></div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" data-px-img-summary-wrap hidden>
                <span class="px-caption" data-px-img-summary></span>
            </div>

            <span class="px-caption">
                Untuk dokumen (PDF, PPT, Word, Excel), pakai
                <a href="{{ route('tools.compress-doc') }}" class="px-tool-cross-link">Kompres dokumen</a>.
            </span>
        </div>
    </x-slot:stepOne>

    <x-slot:stepTwo>
        <div class="d-flex flex-column gap-3">
            <div class="px-field">
                <span class="px-label">Format keluaran</span>
                <div class="px-chips" role="group" aria-label="Format keluaran" data-px-opt-group="outputFormat">
                    <x-px.chip :active="true" data-px-opt-val="original">Asli</x-px.chip>
                    <x-px.chip data-px-opt-val="jpg">JPG</x-px.chip>
                    <x-px.chip data-px-opt-val="png">PNG</x-px.chip>
                    <x-px.chip data-px-opt-val="webp" data-px-webp-chip>WebP</x-px.chip>
                </div>
                <span class="px-hint" data-px-webp-note hidden>
                    Browser ini belum bisa menyimpan WebP. Pilih JPG atau PNG.
                </span>
                <span class="px-hint" data-px-png-note hidden>
                    PNG bersifat lossless sehingga hematnya terbatas. Untuk foto, pilih JPG atau WebP.
                </span>
            </div>

            <div data-px-img-quality-wrap>
                <x-px.slider
                    id="px-img-quality"
                    name="quality"
                    label="Kualitas (JPG dan WebP)"
                    :min="40"
                    :max="100"
                    :step="5"
                    :value="80"
                />
            </div>

            <div class="px-field">
                <span class="px-label">Ubah ukuran</span>
                <div class="px-chips" role="group" aria-label="Cara ubah ukuran" data-px-opt-group="resizeMode">
                    <x-px.chip :active="true" data-px-opt-val="none">Tanpa</x-px.chip>
                    <x-px.chip data-px-opt-val="maxWidth">Lebar maks</x-px.chip>
                    <x-px.chip data-px-opt-val="percent">Persen</x-px.chip>
                </div>
                <span class="px-hint">Gambar tidak pernah diperbesar dan rasio selalu dijaga.</span>
            </div>

            <div class="d-flex flex-column gap-2" data-px-img-panel="maxWidth" hidden>
                <div class="px-chips" role="group" aria-label="Preset lebar maksimal">
                    <x-px.chip data-px-width-preset="1280">1280 px</x-px.chip>
                    <x-px.chip data-px-width-preset="1920">1920 px</x-px.chip>
                    <x-px.chip data-px-width-preset="2560">2560 px</x-px.chip>
                </div>
                <x-px.input
                    id="px-img-max-width"
                    name="max_width"
                    type="number"
                    inputmode="numeric"
                    min="16"
                    max="16000"
                    value="1920"
                    label="Lebar maksimal (px)"
                    data-px-img-max-width
                />
            </div>

            <div data-px-img-panel="percent" hidden>
                <x-px.input
                    id="px-img-percent"
                    name="percent"
                    type="number"
                    inputmode="numeric"
                    min="10"
                    max="100"
                    value="50"
                    label="Ukuran (persen dari asli)"
                    hint="10 sampai 100 persen."
                    data-px-img-percent
                />
            </div>

            <div class="px-error" role="alert" data-px-img-opt-error hidden>
                <x-px.icon name="alert" :size="16" />
                <span data-px-img-opt-error-text></span>
            </div>

            <div class="px-savings-notice">
                <x-px.icon name="lock" :size="16" />
                <span>Lokasi dan data kamera (EXIF) hilang karena gambar di-encode ulang.</span>
            </div>
        </div>
    </x-slot:stepTwo>

    <x-slot:resultExtra>
        <ul class="px-img-results" data-px-img-results hidden></ul>
    </x-slot:resultExtra>
</x-px.tool-layout>
