<x-layouts.app title="Alat">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <div class="flex-grow-1 min-w-0">
                <x-px.privacy-note />
            </div>
            <x-px.wabul mood="happy" :size="48" class="flex-shrink-0" />
        </div>

        <div class="px-tool-hub-grid" role="list" aria-label="Daftar perkakas berkas">
            @foreach ($tools as $tool)
                <div role="listitem" class="d-flex flex-column gap-1 min-w-0">
                    <a
                        href="{{ route($tool['route']) }}"
                        class="px-tool-card flex-grow-1 {{ ! $tool['ready'] ? 'px-tool-card--soon' : '' }}"
                    >
                        <div class="px-tool-card__top">
                            <span class="px-tool-card__icon">
                                <x-px.icon :name="$tool['icon']" :size="48" />
                            </span>

                            @if (! $tool['ready'])
                                <x-px.badge variant="private">Segera</x-px.badge>
                            @endif
                        </div>

                        <div class="d-flex flex-column gap-1 min-w-0">
                            <h2 class="px-tool-card__title">{{ $tool['title'] }}</h2>
                            <p class="px-tool-card__desc">{{ $tool['short_desc'] }}</p>
                        </div>
                    </a>

                    @if (! empty($tool['cross_route']))
                        <span class="px-caption px-1">
                            {{ $tool['cross_prefix'] }}
                            <a href="{{ route($tool['cross_route']) }}" class="px-tool-cross-link">{{ $tool['cross_label'] }}</a>.
                        </span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="px-tool-office-note" role="note">
            <x-px.icon name="warning" :size="16" />
            <div class="d-flex flex-column gap-1 min-w-0">
                <strong>Word/Excel ke PDF belum tersedia di sini.</strong>
                <span>Untuk konversi dokumen Office (Word, Excel, PowerPoint), tetap gunakan iLovePDF atau layanan sejenis.</span>
            </div>
        </div>
    </div>
</x-layouts.app>
