@php
    $tidyEndpoint = $note
        ? route('notes.tidy', $note)
        : route('notes.tidy-draft');
@endphp

<div
    id="wabul-tidy-modal"
    class="px-modal-backdrop"
    data-px-modal-backdrop
    data-px-tidy-modal
    data-px-tidy-context="{{ $context }}"
    data-px-tidy-url="{{ $tidyEndpoint }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="wabul-tidy-modal-title"
    hidden
>
    <div class="px-modal px-modal--wide" data-px-draggable="modal" data-px-drag-handle=".px-modal__head">
        <header class="px-modal__head">
            <span id="wabul-tidy-modal-title" class="d-inline-flex align-items-center gap-2">
                <img src="/assets/brand/logo-icon.svg" alt="" width="16" height="16" class="px-pixel" aria-hidden="true">
                <span>Wabul Rapihin</span>
            </span>
            <button
                type="button"
                class="px-btn px-btn--ghost"
                style="min-width: 44px; min-height: 44px; padding: var(--s1) var(--s2);"
                data-px-modal-close
                aria-label="Tutup modal Wabul Rapihin"
            >
                <x-px.icon name="close" :size="16" />
            </button>
        </header>

        <div class="px-modal__body">
            <div class="visually-hidden" aria-live="polite" data-px-tidy-live></div>

            {{-- Langkah 1: pilih Rapihin atau Ringkas --}}
            <div class="d-flex flex-column gap-4" data-px-tidy-step="choose">
                <div data-px-tidy-intro-wrap>
                    <x-px.dialog name="Wabul" mood="happy" :avatarSize="64" :type="false">
                        Mau Wabul rapihin atau ringkas catatan ini?
                    </x-px.dialog>
                </div>

                <div class="d-flex flex-column gap-2">
                    <span class="px-label">Pilih mode pengolahan</span>
                    <div class="px-chips" role="radiogroup" aria-label="Pilih mode pengolahan catatan">
                        <button
                            type="button"
                            class="px-chip is-active"
                            role="radio"
                            aria-checked="true"
                            data-px-tidy-mode="tidy"
                            data-px-modal-focus
                        >
                            Rapihin
                        </button>
                        <button
                            type="button"
                            class="px-chip"
                            role="radio"
                            aria-checked="false"
                            data-px-tidy-mode="summary"
                        >
                            Ringkas
                        </button>
                    </div>
                </div>

                <p class="px-caption m-0">Isi catatan ini dikirim ke Gemini untuk diolah.</p>

                <div class="d-flex flex-wrap justify-content-end gap-3">
                    <x-px.button type="button" variant="ghost" data-px-modal-close>Batal</x-px.button>
                    <x-px.button type="button" icon="paw" data-px-tidy-run>Proses sekarang</x-px.button>
                </div>
            </div>

            {{-- Langkah 2: sedang memproses --}}
            <div class="px-empty py-4" data-px-tidy-step="loading" hidden>
                <x-px.wabul mood="focus" :size="96" :float="true" />
                <p class="px-prose m-0">Wabul lagi baca catatanmu...</p>
            </div>

            {{-- Langkah 3: galat --}}
            <div class="d-flex flex-column gap-4" data-px-tidy-step="error" hidden>
                <x-px.dialog name="Wabul" mood="sad" :avatarSize="64" :type="false">
                    <span data-px-tidy-error-text>Wabul belum bisa membaca catatan ini. Coba lagi sebentar lagi.</span>
                </x-px.dialog>

                <div class="d-flex flex-wrap justify-content-end gap-3">
                    <x-px.button type="button" variant="ghost" data-px-modal-close>Batal</x-px.button>
                    <x-px.button type="button" variant="lav" data-px-tidy-retry>Coba lagi</x-px.button>
                </div>
            </div>

            {{-- Langkah 4: hasil perbandingan Asli dan Hasil Wabul --}}
            <div class="d-flex flex-column gap-3" data-px-tidy-step="result" hidden>
                <x-px.dialog name="Wabul" mood="excited" :avatarSize="48" :type="false">
                    Ini hasilnya. Cek dulu, pakai kalau sudah cocok.
                </x-px.dialog>

                <div class="px-tidy-tabs" role="tablist" aria-label="Perbandingan isi catatan">
                    <button
                        id="tab-tidy-original"
                        type="button"
                        class="px-chip is-active"
                        role="tab"
                        aria-selected="true"
                        aria-controls="panel-tidy-original"
                        data-px-tidy-tab="original"
                    >
                        Asli
                    </button>
                    <button
                        id="tab-tidy-result"
                        type="button"
                        class="px-chip"
                        role="tab"
                        aria-selected="false"
                        aria-controls="panel-tidy-result"
                        data-px-tidy-tab="result"
                    >
                        Hasil Wabul
                    </button>
                </div>

                <div class="px-tidy-compare">
                    <section
                        id="panel-tidy-original"
                        class="px-tidy-pane"
                        role="tabpanel"
                        aria-labelledby="tab-tidy-original"
                        data-px-tidy-pane="original"
                    >
                        <div class="px-caption mb-2">Asli</div>
                        <div class="px-note-content" data-px-tidy-original></div>
                    </section>

                    <section
                        id="panel-tidy-result"
                        class="px-tidy-pane is-hidden-mobile"
                        role="tabpanel"
                        aria-labelledby="tab-tidy-result"
                        data-px-tidy-pane="result"
                    >
                        <div class="px-caption mb-2">Hasil Wabul</div>
                        <div class="px-note-content" data-px-tidy-result></div>
                    </section>
                </div>

                <p class="px-caption m-0">Isi catatan ini dikirim ke Gemini untuk diolah.</p>

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-2">
                    <x-px.button type="button" variant="ghost" data-px-modal-close>Batal</x-px.button>
                    <x-px.button type="button" variant="ghost" data-px-tidy-retry>Coba lagi</x-px.button>

                    @if ($note)
                        <form method="POST" action="{{ route('notes.tidy-save-new', $note) }}" data-px-tidy-save-new-form>
                            @csrf
                            <input type="hidden" name="content" value="" data-px-tidy-hidden-content>
                            <input type="hidden" name="mode" value="tidy" data-px-tidy-hidden-mode>
                            <x-px.button type="submit" variant="lav">Simpan sebagai catatan baru</x-px.button>
                        </form>
                    @endif

                    @if ($context === 'detail' && $note)
                        <form method="POST" action="{{ route('notes.tidy-apply', $note) }}" data-px-tidy-apply-form>
                            @csrf
                            <input type="hidden" name="content" value="" data-px-tidy-hidden-content>
                            <input type="hidden" name="mode" value="tidy" data-px-tidy-hidden-mode>
                            <x-px.button type="submit" icon="check">Pakai hasil</x-px.button>
                        </form>
                    @else
                        <x-px.button type="button" icon="check" data-px-tidy-apply-draft>Pakai hasil</x-px.button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
