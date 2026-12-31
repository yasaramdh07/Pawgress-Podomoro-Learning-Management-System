@props([
    'dismissible' => false,
])

<section
    {{ $attributes->class(['px-card', 'px-install-card']) }}
    data-px-install-card
    data-px-install-dismissible="{{ $dismissible ? '1' : '0' }}"
    aria-label="Pasang aplikasi Pawgress"
    hidden
>
    <div class="px-card__head">
        <span>Pasang Pawgress</span>
    </div>

    <div class="px-card__body d-flex flex-column gap-3">
        <div class="d-flex align-items-center gap-3">
            <x-px.wabul mood="happy" :size="48" class="flex-shrink-0" />
            <p class="px-prose m-0 min-w-0">
                Buka lebih cepat dari layar utama, tanpa bilah browser.
            </p>
        </div>

        {{-- Mode Android / Desktop Chromium (beforeinstallprompt) --}}
        <div data-px-install-prompt-view class="d-flex flex-wrap align-items-center gap-2">
            <x-px.button type="button" icon="install" data-px-install-trigger>
                Pasang aplikasi
            </x-px.button>

            @if ($dismissible)
                <x-px.button type="button" variant="ghost" data-px-install-dismiss>
                    Nanti
                </x-px.button>
            @endif
        </div>

        {{-- Mode iPhone / iPad Safari (petunjuk 3 langkah) --}}
        <div data-px-install-ios-view class="d-flex flex-column gap-3" hidden>
            <ol class="px-install-steps m-0">
                <li class="px-install-step">
                    <span class="px-install-step__num" aria-hidden="true">1.</span>
                    <x-px.icon name="share-ios" :size="16" class="flex-shrink-0" />
                    <span class="min-w-0">Ketuk ikon <strong>Bagikan</strong> di Safari.</span>
                </li>
                <li class="px-install-step">
                    <span class="px-install-step__num" aria-hidden="true">2.</span>
                    <x-px.icon name="install" :size="16" class="flex-shrink-0" />
                    <span class="min-w-0">Pilih <strong>&ldquo;Tambah ke Layar Utama&rdquo;</strong>.</span>
                </li>
                <li class="px-install-step">
                    <span class="px-install-step__num" aria-hidden="true">3.</span>
                    <x-px.icon name="phone" :size="16" class="flex-shrink-0" />
                    <span class="min-w-0">Buka <strong>Pawgress</strong> dari layar utama.</span>
                </li>
            </ol>

            @if ($dismissible)
                <div class="d-flex flex-wrap">
                    <x-px.button type="button" variant="ghost" data-px-install-dismiss>
                        Nanti
                    </x-px.button>
                </div>
            @endif
        </div>
    </div>
</section>
