<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2b1b4a">
    <title>Kamu lagi offline · Pawgress</title>
    <style>
        :root {
            --bg: #2b1b4a;
            --bg-deep: #1a0f30;
            --panel: #4a2c7a;
            --panel-2: #3a2262;
            --pink: #ff6ec7;
            --pink-hi: #ff8bd3;
            --lav: #c9a7ff;
            --gold: #ffe66d;
            --text: #fff5fb;
            --text-dim: #cbb8e8;
            --bw: 4px;
            --shadow: 4px 4px 0 #1a0f30;
            --safe-top: env(safe-area-inset-top, 0px);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
            --safe-left: env(safe-area-inset-left, 0px);
            --safe-right: env(safe-area-inset-right, 0px);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            border-radius: 0 !important;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
            padding: 0;
            background-color: var(--bg);
            color: var(--text);
            font-family: ui-monospace, "Cascadia Mono", "Consolas", "Courier New", monospace;
            font-size: 18px;
            line-height: 1.45;
            overflow-x: clip;
        }

        .px-offline-wrap {
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding:
                calc(24px + var(--safe-top))
                max(12px, var(--safe-right))
                calc(24px + var(--safe-bottom))
                max(12px, var(--safe-left));
        }

        @media (min-width: 390px) {
            .px-offline-wrap {
                padding-left: max(16px, var(--safe-left));
                padding-right: max(16px, var(--safe-right));
            }
        }

        .px-offline-card {
            width: 100%;
            max-width: 420px;
            background: var(--panel);
            border: var(--bw) solid var(--bg-deep);
            box-shadow: var(--shadow);
        }

        .px-offline-card__head {
            background: var(--panel-2);
            border-bottom: var(--bw) solid var(--bg-deep);
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--lav);
        }

        .px-offline-card__body {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 16px;
            padding: 28px 16px;
        }

        .px-offline-mascot {
            width: 96px;
            height: 96px;
            display: block;
            image-rendering: pixelated;
        }

        .px-offline-title {
            margin: 0;
            font-size: 20px;
            line-height: 1.35;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: var(--text);
            overflow-wrap: anywhere;
        }

        .px-offline-text {
            margin: 0;
            max-width: 34ch;
            font-size: 17px;
            line-height: 1.45;
            color: var(--text-dim);
            overflow-wrap: anywhere;
        }

        .px-offline-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            min-width: 160px;
            max-width: 100%;
            margin-top: 4px;
            padding: 12px 20px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: var(--bg-deep);
            background: var(--pink);
            border: var(--bw) solid var(--bg-deep);
            box-shadow: var(--shadow);
            cursor: pointer;
            touch-action: manipulation;
            user-select: none;
        }

        .px-offline-btn:active {
            transform: translate(4px, 4px);
            box-shadow: none;
        }

        .px-offline-btn:focus-visible {
            outline: 4px solid var(--gold);
            outline-offset: 2px;
        }

        @media (hover: hover) {
            .px-offline-btn:hover {
                background: var(--pink-hi);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .px-offline-btn:active {
                transform: none;
            }
        }
    </style>
</head>
<body>
    <main class="px-offline-wrap">
        <section class="px-offline-card" aria-labelledby="px-offline-heading">
            <div class="px-offline-card__head">PAWGRESS · OFFLINE</div>
            <div class="px-offline-card__body">
                <svg
                    class="px-offline-mascot"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 16 16"
                    width="96"
                    height="96"
                    shape-rendering="crispEdges"
                    role="img"
                    aria-label="Wabul sedang mengantuk"
                >
                    <rect x="2" y="1" width="2" height="1" fill="#1a0f30"/><rect x="12" y="1" width="2" height="1" fill="#1a0f30"/>
                    <rect x="1" y="2" width="1" height="1" fill="#1a0f30"/><rect x="2" y="2" width="2" height="1" fill="#ff6ec7"/><rect x="4" y="2" width="1" height="1" fill="#1a0f30"/><rect x="11" y="2" width="1" height="1" fill="#1a0f30"/><rect x="12" y="2" width="2" height="1" fill="#ff6ec7"/><rect x="14" y="2" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="3" width="1" height="1" fill="#1a0f30"/><rect x="2" y="3" width="1" height="1" fill="#ff6ec7"/><rect x="3" y="3" width="2" height="1" fill="#c9a7ff"/><rect x="5" y="3" width="1" height="1" fill="#1a0f30"/><rect x="10" y="3" width="1" height="1" fill="#1a0f30"/><rect x="11" y="3" width="2" height="1" fill="#c9a7ff"/><rect x="13" y="3" width="1" height="1" fill="#ff6ec7"/><rect x="14" y="3" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="4" width="1" height="1" fill="#1a0f30"/><rect x="2" y="4" width="4" height="1" fill="#c9a7ff"/><rect x="6" y="4" width="4" height="1" fill="#1a0f30"/><rect x="10" y="4" width="4" height="1" fill="#c9a7ff"/><rect x="14" y="4" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="5" width="1" height="1" fill="#1a0f30"/><rect x="2" y="5" width="12" height="1" fill="#c9a7ff"/><rect x="14" y="5" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="6" width="1" height="1" fill="#1a0f30"/><rect x="2" y="6" width="12" height="1" fill="#c9a7ff"/><rect x="14" y="6" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="7" width="1" height="1" fill="#1a0f30"/><rect x="2" y="7" width="1" height="1" fill="#c9a7ff"/><rect x="3" y="7" width="3" height="1" fill="#1a0f30"/><rect x="6" y="7" width="4" height="1" fill="#c9a7ff"/><rect x="10" y="7" width="3" height="1" fill="#1a0f30"/><rect x="13" y="7" width="1" height="1" fill="#c9a7ff"/><rect x="14" y="7" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="8" width="1" height="1" fill="#1a0f30"/><rect x="2" y="8" width="1" height="1" fill="#c9a7ff"/><rect x="3" y="8" width="2" height="1" fill="#ff6ec7"/><rect x="5" y="8" width="6" height="1" fill="#c9a7ff"/><rect x="11" y="8" width="2" height="1" fill="#ff6ec7"/><rect x="13" y="8" width="1" height="1" fill="#c9a7ff"/><rect x="14" y="8" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="9" width="1" height="1" fill="#1a0f30"/><rect x="2" y="9" width="5" height="1" fill="#c9a7ff"/><rect x="7" y="9" width="2" height="1" fill="#ff6ec7"/><rect x="9" y="9" width="5" height="1" fill="#c9a7ff"/><rect x="14" y="9" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="10" width="1" height="1" fill="#1a0f30"/><rect x="2" y="10" width="12" height="1" fill="#c9a7ff"/><rect x="14" y="10" width="1" height="1" fill="#1a0f30"/>
                    <rect x="1" y="11" width="1" height="1" fill="#1a0f30"/><rect x="2" y="11" width="5" height="1" fill="#c9a7ff"/><rect x="7" y="11" width="2" height="1" fill="#1a0f30"/><rect x="9" y="11" width="5" height="1" fill="#c9a7ff"/><rect x="14" y="11" width="1" height="1" fill="#1a0f30"/>
                    <rect x="2" y="12" width="1" height="1" fill="#1a0f30"/><rect x="3" y="12" width="10" height="1" fill="#c9a7ff"/><rect x="13" y="12" width="1" height="1" fill="#1a0f30"/>
                    <rect x="3" y="13" width="10" height="1" fill="#1a0f30"/>
                </svg>

                <h1 id="px-offline-heading" class="px-offline-title">Kamu lagi offline</h1>

                <p class="px-offline-text">
                    Pawgress butuh internet buat memuat data. Cek koneksi lalu coba lagi.
                </p>

                <button type="button" id="px-offline-retry" class="px-offline-btn">
                    Coba lagi
                </button>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var btn = document.getElementById('px-offline-retry');
            if (btn) {
                btn.addEventListener('click', function () {
                    window.location.reload();
                });
            }
        })();
    </script>
</body>
</html>
