<x-layouts.app title="Wabul Run">
    <div
        class="px-game-shell"
        data-px-wabul-run
        data-score-url="{{ $scoreUrl }}"
        data-best-score="{{ $bestScore }}"
        data-partner-best="{{ $partnerBest }}"
        data-partner-name="{{ $partnerName }}"
        data-timer-url="{{ $timerUrl }}"
        data-hub-url="{{ $hubUrl }}"
    >
        <div class="px-game-hud">
            <div class="px-game-hud__left">
                <x-px.button :href="$hubUrl" variant="ghost" icon="arrow-left" class="px-game-back-btn">
                    Kembali
                </x-px.button>
                <span class="px-game-hud__title">Wabul Run</span>
            </div>

            <div class="px-game-hud__right">
                <span class="px-badge px-badge--info">
                    Rekor: <span data-px-game-best>{{ $bestScore }}</span>
                </span>
                <span class="px-badge px-badge--done">
                    Koin: <span data-px-run-coins>0</span>
                </span>
                <span class="px-game-hud__score" aria-label="Jarak tempuh dalam lantai">
                    <span data-px-game-score>0</span>
                </span>
            </div>
        </div>

        <div class="px-game-stage" data-px-game-stage>
            <canvas
                class="px-game-canvas"
                data-px-game-canvas
                aria-label="Kanvas 3D Wabul Run. Geser kiri atau kanan untuk pindah jalur, ketuk layar untuk melompat."
            ></canvas>

            <div class="px-game-overlay" data-px-game-loading>
                <div class="px-game-overlay__box">
                    <x-px.wabul mood="focus" :size="72" />
                    <p class="px-prose m-0">Memuat game 3D...</p>
                </div>
            </div>

            <div class="px-game-overlay" data-px-game-error hidden>
                <div class="px-game-overlay__box">
                    <x-px.wabul mood="sad" :size="72" />
                    <p class="px-prose m-0">Game gagal dimuat. Cek koneksi lalu coba lagi.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <x-px.button type="button" variant="lav" data-px-game-retry>
                            Coba lagi
                        </x-px.button>
                        <x-px.button :href="$hubUrl" variant="ghost">
                            Kembali
                        </x-px.button>
                    </div>
                </div>
            </div>

            <div class="px-game-overlay" data-px-game-no-webgl hidden>
                <div class="px-game-overlay__box">
                    <x-px.wabul mood="sad" :size="72" />
                    <p class="px-prose m-0">Perangkat ini belum mendukung game 3D.</p>
                    <x-px.button :href="$hubUrl" variant="lav">
                        Kembali ke Game
                    </x-px.button>
                </div>
            </div>

            <div
                class="px-game-overlay"
                data-px-game-over
                role="dialog"
                aria-modal="true"
                aria-labelledby="px-run-gameover-heading"
                hidden
            >
                <div class="px-game-overlay__box px-game-overlay__box--dialog">
                    <div data-px-gameover-mood="excited" hidden>
                        <x-px.wabul mood="excited" :size="80" :float="true" />
                    </div>
                    <div data-px-gameover-mood="sad">
                        <x-px.wabul mood="sad" :size="80" />
                    </div>

                    <div class="d-flex flex-column gap-1 w-100">
                        <div id="px-run-gameover-heading" class="px-dialog__name">Wabul</div>
                        <p class="px-prose m-0" data-px-gameover-text>Wabul nabrak di 0 lantai.</p>
                        <p class="px-caption m-0" data-px-gameover-meta></p>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2 w-100">
                        <x-px.button type="button" icon="play" data-px-game-restart>
                            Main lagi
                        </x-px.button>
                        <x-px.button :href="$timerUrl" variant="lav" icon="clock">
                            Balik ke belajar
                        </x-px.button>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-game-controls">
            <div class="px-run-controls-row">
                <button
                    type="button"
                    class="px-btn px-btn--ghost px-run-ctrl-btn"
                    data-px-run-left
                    aria-label="Geser ke jalur kiri"
                >
                    &lt; Kiri
                </button>
                <button
                    type="button"
                    class="px-btn px-run-ctrl-btn px-run-ctrl-btn--jump"
                    data-px-run-jump
                >
                    Lompat
                </button>
                <button
                    type="button"
                    class="px-btn px-btn--ghost px-run-ctrl-btn"
                    data-px-run-right
                    aria-label="Geser ke jalur kanan"
                >
                    Kanan &gt;
                </button>
            </div>
            <p class="px-caption m-0 text-center">
                Geser / tombol panah untuk pindah jalur, ketuk / Spasi untuk lompat · Rekor {{ $partnerName }}: {{ $partnerBest }}
            </p>
        </div>

        <div class="visually-hidden" aria-live="polite" data-px-game-announce></div>
    </div>

    @php
        $gameAssetV = fn (string $path) => asset($path) . '?v=' . (is_file(public_path($path)) ? filemtime(public_path($path)) : '0');
    @endphp
    <script src="{{ $gameAssetV('assets/js/game-3d-shared.js') }}"></script>
    <script src="{{ $gameAssetV('assets/js/wabul-run-rules.js') }}"></script>
    <script src="{{ $gameAssetV('assets/js/wabul-run.js') }}"></script>
</x-layouts.app>
