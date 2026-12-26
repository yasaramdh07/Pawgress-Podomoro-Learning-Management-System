@props([
    'chart',
])

@php
    $plot = $chart['plot'];
    $axis = $chart['axis_dates'];
    $targetLine = $chart['target_line'];
    $deadlineLine = $chart['deadline_line'];
@endphp

<div class="d-flex flex-column gap-3">
    <div class="d-flex flex-wrap align-items-center gap-3 px-caption">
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

        @if ($targetLine)
            <span>
                <i class="px-chart-line-key px-chart-line-key--target" aria-hidden="true"></i>
                {{ $targetLine['label'] }}
            </span>
        @endif

        @if ($deadlineLine)
            <span>
                <i class="px-chart-line-key {{ $deadlineLine['is_overdue'] ? 'px-chart-line-key--late' : 'px-chart-line-key--deadline' }}" aria-hidden="true"></i>
                {{ $deadlineLine['label'] }}
            </span>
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
            {{-- Latar area plot --}}
            <rect
                x="{{ $plot['left'] - 2 }}"
                y="{{ $plot['top'] - 2 }}"
                width="{{ $plot['width'] + 4 }}"
                height="{{ $plot['height'] + 4 }}"
                fill="var(--ink)"
            />
            <rect
                x="{{ $plot['left'] }}"
                y="{{ $plot['top'] }}"
                width="{{ $plot['width'] }}"
                height="{{ $plot['height'] }}"
                fill="var(--remain)"
            />

            {{-- Label sumbu Y ringkas --}}
            @foreach ($chart['y_ticks'] as $tick)
                <rect x="{{ $plot['left'] - 4 }}" y="{{ $tick['y'] }}" width="4" height="2" fill="var(--text-dim)" />
                <text
                    x="{{ $plot['left'] - 6 }}"
                    y="{{ $tick['y'] + 4 }}"
                    fill="var(--text-dim)"
                    font-family="var(--font-body)"
                    font-size="12"
                    text-anchor="end"
                >
                    {{ $tick['label'] }}
                </text>
            @endforeach

            {{-- Garis putus-putus datar untuk target --}}
            @if ($targetLine)
                <line
                    x1="{{ $plot['left'] }}"
                    y1="{{ $targetLine['y'] }}"
                    x2="{{ $plot['right'] }}"
                    y2="{{ $targetLine['y'] }}"
                    stroke="var(--done)"
                    stroke-width="2"
                    stroke-dasharray="6 4"
                />
            @endif

            {{-- Garis tegak untuk deadline --}}
            @if ($deadlineLine)
                <line
                    x1="{{ $deadlineLine['x'] }}"
                    y1="{{ $plot['top'] }}"
                    x2="{{ $deadlineLine['x'] }}"
                    y2="{{ $plot['bottom'] }}"
                    stroke="{{ $deadlineLine['is_overdue'] ? 'var(--late)' : 'var(--gold)' }}"
                    stroke-width="2"
                    stroke-dasharray="4 4"
                />
            @endif

            {{-- Garis tangga kumulatif setoran & titik per setoran --}}
            @if ($chart['has_data'])
                <path
                    d="{{ $chart['step_path'] }}"
                    fill="none"
                    stroke="var(--text)"
                    stroke-width="2"
                />

                @foreach ($chart['points'] as $pt)
                    <rect
                        x="{{ $pt['x'] - 4 }}"
                        y="{{ $pt['y'] - 4 }}"
                        width="8"
                        height="8"
                        fill="var(--ink)"
                    />
                    <rect
                        x="{{ $pt['x'] - 3 }}"
                        y="{{ $pt['y'] - 3 }}"
                        width="6"
                        height="6"
                        fill="{{ $pt['role'] === 'me' ? 'var(--me)' : 'var(--partner)' }}"
                    />
                @endforeach
            @else
                <text
                    x="{{ $plot['left'] + intdiv($plot['width'], 2) }}"
                    y="{{ $plot['top'] + intdiv($plot['height'], 2) + 4 }}"
                    fill="var(--text-dim)"
                    font-family="var(--font-body)"
                    font-size="14"
                    text-anchor="middle"
                >
                    Belum ada setoran
                </text>
            @endif

            {{-- Sumbu minimal tanggal awal / tengah / akhir --}}
            <text
                x="{{ $axis['start']['x'] }}"
                y="152"
                fill="var(--text-dim)"
                font-family="var(--font-body)"
                font-size="12"
                text-anchor="start"
            >
                {{ $axis['start']['label'] }}
            </text>
            <text
                x="{{ $axis['mid']['x'] }}"
                y="152"
                fill="var(--text-dim)"
                font-family="var(--font-body)"
                font-size="12"
                text-anchor="middle"
            >
                {{ $axis['mid']['label'] }}
            </text>
            <text
                x="{{ $axis['end']['x'] }}"
                y="152"
                fill="var(--text-dim)"
                font-family="var(--font-body)"
                font-size="12"
                text-anchor="end"
            >
                {{ $axis['end']['label'] }}
            </text>
        </svg>
    </div>

    {{-- Tabel pendamping alternatif teks --}}
    @if ($chart['has_data'])
        <details class="px-chart-alt">
            <summary class="px-chart-alt__summary">
                <span>Tabel angka kumulatif ({{ count($chart['points']) }} setoran)</span>
            </summary>
            <div class="px-chart-alt__body">
                <table class="px-resp-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Penyetor</th>
                            <th scope="col" class="is-num">Setoran</th>
                            <th scope="col" class="is-num">Kumulatif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($chart['points'] as $pt)
                            <tr>
                                <td class="px-resp-table__primary" data-label="Tanggal">
                                    <strong>{{ $pt['date_short'] }}</strong>
                                </td>
                                <td data-label="Penyetor">{{ $pt['user_label'] }}</td>
                                <td class="is-num" data-label="Setoran">
                                    <x-px.money :amount="$pt['amount']" size="sm" />
                                </td>
                                <td class="is-num" data-label="Kumulatif">
                                    <x-px.money :amount="$pt['cumulative']" size="sm" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</div>
