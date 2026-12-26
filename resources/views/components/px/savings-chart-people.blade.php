@props([
    'chart',
])

<div class="d-flex flex-column gap-3">
    <div role="img" aria-label="{{ $chart['aria_label'] }}">
        <svg
            class="px-svg-chart"
            viewBox="{{ $chart['view_box'] }}"
            width="100%"
            shape-rendering="crispEdges"
            xmlns="http://www.w3.org/2000/svg"
        >
            @foreach ($chart['rows'] as $row)
                @php
                    $y = (int) $row['y'];
                    $barFill = $row['role'] === 'me' ? 'var(--me)' : 'var(--partner)';
                    $frameFill = ($row['obligation'] > 0 && $row['contributed'] >= $row['obligation'])
                        ? 'var(--done)'
                        : 'var(--ink)';
                @endphp

                <text x="2" y="{{ $y + 13 }}" fill="var(--text)" font-family="var(--font-body)" font-size="14">
                    {{ $row['short_label'] }}
                </text>
                <text x="318" y="{{ $y + 13 }}" fill="var(--text-dim)" font-family="var(--font-body)" font-size="14" text-anchor="end">
                    {{ $row['compact_pair'] }}
                </text>

                <rect x="0" y="{{ $y + 18 }}" width="320" height="22" fill="{{ $frameFill }}" />
                <rect x="{{ $chart['track_x'] }}" y="{{ $y + 20 }}" width="{{ $chart['track_width'] }}" height="18" fill="var(--remain)" />

                @if ($row['fill_width'] > 0)
                    <rect
                        class="px-svg-bar-grow"
                        x="{{ $chart['track_x'] }}"
                        y="{{ $y + 20 }}"
                        width="{{ $row['fill_width'] }}"
                        height="18"
                        fill="{{ $barFill }}"
                    />
                @endif

                {{-- Garis tipis penanda 100% --}}
                <rect
                    x="{{ $chart['marker_x'] }}"
                    y="{{ $y + 16 }}"
                    width="2"
                    height="26"
                    fill="var(--gold)"
                />
            @endforeach
        </svg>
    </div>

    <div class="d-flex align-items-center justify-content-end gap-2 px-caption">
        <span class="px-chart-marker-swatch" aria-hidden="true"></span>
        <span>Penanda kewajiban 100%</span>
    </div>

    {{-- Daftar pendamping (alternatif teks lengkap) --}}
    <div class="row g-3">
        @foreach ($chart['rows'] as $row)
            <div class="col-12 col-md-6 d-flex flex-column gap-1">
                <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                    <span>
                        <i class="px-swatch {{ $row['role'] === 'me' ? 'px-swatch--me' : 'px-swatch--partner' }}" aria-hidden="true"></i>
                        <strong>{{ $row['label'] }}</strong>
                    </span>
                    <div>
                        <x-px.money :amount="$row['contributed']" size="sm" />
                        <span class="px-caption">/</span>
                        <x-px.money :amount="$row['obligation']" size="sm" />
                    </div>
                </div>

                <div class="d-flex justify-content-between gap-2 px-caption">
                    @if ($row['excess'] > 0)
                        <span style="color: var(--done);">lebih <x-px.money :amount="$row['excess']" size="sm" /></span>
                    @elseif ($row['remaining'] > 0)
                        <span>Sisa <x-px.money :amount="$row['remaining']" size="sm" /></span>
                    @elseif ($row['obligation'] > 0)
                        <span style="color: var(--done);">Kewajiban terpenuhi</span>
                    @else
                        <span>Belum ada kewajiban</span>
                    @endif

                    @if ($row['progress_percent'] !== null)
                        <span>{{ $row['progress_percent'] }}%</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
