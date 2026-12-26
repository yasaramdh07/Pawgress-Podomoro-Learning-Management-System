@props([
    'chart',
])

<div class="d-flex flex-column gap-3">
    @if (! $chart['has_bars'])
        <div role="img" aria-label="{{ $chart['aria_label'] }}" class="px-savings-notice">
            <x-px.icon name="chart" :size="16" />
            <span>Belum ada keperluan dengan perkiraan biaya untuk digambar.</span>
        </div>
    @else
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-caption">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span>
                    <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                    {{ $chart['me_label'] }}
                </span>
                @if (! empty($chart['partner_label']))
                    <span>
                        <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                        {{ $chart['partner_label'] }}
                    </span>
                @endif
            </div>

            @if ($chart['unbudgeted_count'] > 0)
                <span>{{ $chart['unbudgeted_count'] }} keperluan belum berbudget</span>
            @endif
        </div>

        <div role="img" aria-label="{{ $chart['aria_label'] }}">
            <svg
                class="px-svg-chart"
                viewBox="{{ $chart['view_box'] }}"
                width="100%"
                shape-rendering="crispEdges"
                xmlns="http://www.w3.org/2000/svg"
            >
                @foreach ($chart['bars'] as $bar)
                    @php
                        $y = (int) $bar['y'];
                        $bx = (int) $bar['bar_x'];
                        $meW = (int) $bar['me_width'];
                        $partnerW = (int) $bar['partner_width'];
                        $totalW = (int) $bar['total_width'];
                    @endphp

                    {{-- Nama di atas batang --}}
                    <text x="2" y="{{ $y + 13 }}" fill="var(--text)" font-family="var(--font-body)" font-size="14">
                        {{ $bar['short_name'] }}
                    </text>

                    {{-- Batang proporsional dengan pembagian dua warna penanggung --}}
                    <rect x="0" y="{{ $y + 18 }}" width="{{ $totalW + 4 }}" height="18" fill="var(--ink)" />
                    <rect x="{{ $bx }}" y="{{ $y + 20 }}" width="{{ $totalW }}" height="14" fill="var(--remain)" />

                    @if ($meW > 0)
                        <rect
                            class="px-svg-bar-grow"
                            x="{{ $bx }}"
                            y="{{ $y + 20 }}"
                            width="{{ $meW }}"
                            height="14"
                            fill="var(--me)"
                        />
                    @endif

                    @if ($partnerW > 0)
                        <rect
                            class="px-svg-bar-grow"
                            x="{{ $bx + $meW }}"
                            y="{{ $y + 20 }}"
                            width="{{ $partnerW }}"
                            height="14"
                            fill="var(--partner)"
                        />
                    @endif

                    {{-- Nominal di kanan --}}
                    <text x="318" y="{{ $y + 31 }}" fill="var(--text)" font-family="var(--font-body)" font-size="14" text-anchor="end">
                        {{ $bar['amount_label'] }}
                    </text>
                @endforeach
            </svg>
        </div>

        <p class="visually-hidden">
            Rincian angka lengkap tiap keperluan tercantum pada tabel Daftar Keperluan di bawah diagram ini.
        </p>
    @endif
</div>
