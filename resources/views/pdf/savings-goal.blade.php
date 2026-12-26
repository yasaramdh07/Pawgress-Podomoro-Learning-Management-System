<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Celengan: {{ $goalTitle }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 18mm 20mm 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            line-height: 1.4;
            color: #1a0f30;
            background: #ffffff;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .band {
            background: #2b1b4a;
            color: #ffffff;
            padding: 12pt 14pt;
            margin-bottom: 10pt;
        }

        .band-logo {
            height: 22pt;
            width: auto;
            display: block;
            margin-bottom: 6pt;
        }

        .band-title {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
            color: #ffffff;
            word-wrap: break-word;
        }

        .band-sub {
            margin: 3pt 0 0 0;
            font-size: 8.5pt;
            color: #cbb8e8;
        }

        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12pt;
            border: 1pt solid #d9cdf0;
        }

        .meta-box td {
            padding: 5pt 8pt;
            border-bottom: 1pt solid #ece6f7;
            vertical-align: top;
            font-size: 9pt;
        }

        .meta-label {
            width: 22%;
            color: #5b487a;
            font-weight: bold;
        }

        .section-title {
            margin: 12pt 0 6pt 0;
            padding-bottom: 3pt;
            border-bottom: 1.5pt solid #2b1b4a;
            font-size: 11pt;
            font-weight: bold;
            color: #1a0f30;
            text-transform: uppercase;
        }

        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
        }

        .summary-grid td {
            width: 25%;
            padding: 6pt 8pt;
            border: 1pt solid #d9cdf0;
            background: #f6f0ff;
            vertical-align: top;
        }

        .summary-label {
            display: block;
            font-size: 8pt;
            color: #5b487a;
            margin-bottom: 2pt;
        }

        .summary-val {
            display: block;
            font-size: 10.5pt;
            font-weight: bold;
            text-align: right;
            color: #1a0f30;
        }

        .bar-track {
            width: 100%;
            height: 12pt;
            background: #ece6f7;
            border: 1pt solid #d9cdf0;
            overflow: hidden;
            font-size: 0;
            line-height: 0;
        }

        .bar-seg {
            display: inline-block;
            height: 12pt;
            vertical-align: top;
        }

        .bar-track--sm {
            height: 7pt;
        }

        .bar-track--sm .bar-seg {
            height: 7pt;
        }

        .legend-line {
            margin-top: 5pt;
            font-size: 8.5pt;
            color: #1a0f30;
        }

        .swatch {
            display: inline-block;
            width: 8pt;
            height: 8pt;
            border: 0.75pt solid #1a0f30;
            vertical-align: middle;
            margin-right: 3pt;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
            table-layout: fixed;
        }

        table.data-table thead {
            display: table-header-group;
        }

        table.data-table tfoot {
            display: table-row-group;
        }

        table.data-table tr {
            page-break-inside: avoid;
        }

        table.data-table th,
        table.data-table td {
            padding: 5pt 6pt;
            border: 1pt solid #d9cdf0;
            vertical-align: top;
            font-size: 9pt;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.data-table thead th {
            background: #2b1b4a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
        }

        table.data-table tbody tr:nth-child(even) td {
            background: #f6f0ff;
        }

        table.data-table tfoot td {
            background: #ece6f7;
            font-weight: bold;
        }

        .num {
            text-align: right !important;
            white-space: nowrap;
        }

        .muted {
            color: #5b487a;
            font-size: 8pt;
        }

        .empty-note {
            padding: 8pt;
            border: 1pt solid #d9cdf0;
            background: #f6f0ff;
            color: #5b487a;
            font-size: 9pt;
            margin-bottom: 10pt;
        }

        .pdf-footer {
            position: fixed;
            right: 0;
            bottom: -12mm;
            font-size: 8.5pt;
            color: #5b487a;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="pdf-footer">Dibuat dengan Pawgress</div>

    <div class="band">
        @if ($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="Pawgress" class="band-logo">
        @endif
        <h1 class="band-title">Celengan: {{ $goalTitle }}</h1>
        <p class="band-sub">Hanya mencatat · Celengan Pawgress tidak menyimpan uang sungguhan.</p>
    </div>

    <table class="meta-box">
        <tr>
            <td class="meta-label">Kategori</td>
            <td>{{ $categoryLabel }}</td>
            <td class="meta-label">Status</td>
            <td>{{ $statusLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kegiatan</td>
            <td>{{ $activityDateLabel }}</td>
            <td class="meta-label">Deadline</td>
            <td>{{ $deadlineLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Dicetak</td>
            <td>{{ $printedAtLabel }}</td>
            <td class="meta-label">Perlu Setor</td>
            <td>{{ $summaryView['need_fmt'] }}</td>
        </tr>
        @if (filled($goalNote))
            <tr>
                <td class="meta-label">Catatan</td>
                <td colspan="3">{{ $goalNote }}</td>
            </tr>
        @endif
    </table>

    <h2 class="section-title">Ringkasan</h2>
    <table class="summary-grid">
        <tr>
            <td>
                <span class="summary-label">Target</span>
                <span class="summary-val">{{ $summaryView['target_fmt'] }}</span>
            </td>
            <td>
                <span class="summary-label">Terkumpul</span>
                <span class="summary-val">{{ $summaryView['collected_fmt'] }}</span>
            </td>
            <td>
                <span class="summary-label">Sisa</span>
                <span class="summary-val">{{ $summaryView['remaining_fmt'] }}</span>
            </td>
            <td>
                <span class="summary-label">Progres</span>
                <span class="summary-val">{{ $summaryView['progress_fmt'] }}</span>
            </td>
        </tr>
    </table>

    @if ($summaryView['has_target'])
        <div class="bar-track">
            @if ($summaryView['first_seg_pct'] > 0)
                <div class="bar-seg" style="width: {{ $summaryView['first_seg_pct'] }}%; background: {{ $summaryView['first_color'] }};"></div>
            @endif
            @if ($summaryView['second_seg_pct'] > 0)
                <div class="bar-seg" style="width: {{ $summaryView['second_seg_pct'] }}%; background: {{ $summaryView['second_color'] }};"></div>
            @endif
            @if ($summaryView['remain_seg_pct'] > 0)
                <div class="bar-seg" style="width: {{ $summaryView['remain_seg_pct'] }}%; background: #ece6f7;"></div>
            @endif
        </div>
    @endif

    <div class="legend-line">
        <span>
            <span class="swatch" style="background: {{ $summaryView['first_color'] }};"></span>
            <strong>{{ $summaryView['first_name'] }}:</strong> {{ $summaryView['first_collected_fmt'] }}
        </span>
        @if ($summaryView['second_name'])
            &nbsp;&nbsp;·&nbsp;&nbsp;
            <span>
                <span class="swatch" style="background: {{ $summaryView['second_color'] }};"></span>
                <strong>{{ $summaryView['second_name'] }}:</strong> {{ $summaryView['second_collected_fmt'] }}
            </span>
        @endif
    </div>

    <h2 class="section-title">Per Orang</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 26%;">Nama &amp; Progres</th>
                <th class="num" style="width: 18%;">Kewajiban</th>
                <th class="num" style="width: 18%;">Setoran</th>
                <th class="num" style="width: 19%;">Sisa / Lebih</th>
                <th class="num" style="width: 19%;">Perlu Setor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($peopleRows as $person)
                <tr>
                    <td>
                        <div>
                            <span class="swatch" style="background: {{ $person['color'] }};"></span>
                            <strong>{{ $person['name'] }}</strong>
                            <span class="muted">({{ $person['progress_label'] }})</span>
                        </div>
                        <div class="bar-track bar-track--sm" style="margin-top: 3pt;">
                            @if ($person['bar_percent'] > 0)
                                <div class="bar-seg" style="width: {{ $person['bar_percent'] }}%; background: {{ $person['color'] }};"></div>
                            @endif
                        </div>
                    </td>
                    <td class="num">{{ $person['obligation_fmt'] }}</td>
                    <td class="num">{{ $person['contributed_fmt'] }}</td>
                    <td class="num">{{ $person['remain_or_excess_fmt'] }}</td>
                    <td class="num">{{ $person['need_fmt'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="section-title">Keperluan</h2>
    @if ($itemRows === [])
        <div class="empty-note">Belum ada rincian keperluan tercatat.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 25%;">Keperluan</th>
                    <th class="num" style="width: 16%;">Perkiraan</th>
                    <th class="num" style="width: 15%;">Aktual</th>
                    <th class="num" style="width: 15%;">Selisih</th>
                    <th style="width: 29%;">Penanggung &amp; Bagian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($itemRows as $row)
                    <tr>
                        <td>
                            <strong>{{ $row['name'] }}</strong>
                            @if ($row['bar'])
                                <div style="width: {{ $row['bar']['bar_width_pct'] }}%; margin-top: 3pt;">
                                    <div class="bar-track bar-track--sm">
                                        @if ($row['bar']['first_pct'] > 0)
                                            <div class="bar-seg" style="width: {{ $row['bar']['first_pct'] }}%; background: {{ $summaryView['first_color'] }};"></div>
                                        @endif
                                        @if ($row['bar']['second_pct'] > 0)
                                            <div class="bar-seg" style="width: {{ $row['bar']['second_pct'] }}%; background: {{ $summaryView['second_color'] }};"></div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </td>
                        <td class="num">{{ $row['estimated_fmt'] }}</td>
                        <td class="num">{{ $row['actual_fmt'] }}</td>
                        <td class="num">{{ $row['variance_fmt'] }}</td>
                        <td>
                            <div>{{ $row['share_label'] }}</div>
                            <div class="muted">{{ $row['portions_fmt'] }}</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="num">{{ $itemsTotalView['estimated_fmt'] }}</td>
                    <td class="num">{{ $itemsTotalView['actual_fmt'] }}</td>
                    <td class="num">{{ $itemsTotalView['variance_fmt'] }}</td>
                    <td>{{ $itemsTotalView['portions_fmt'] }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <h2 class="section-title">Setoran</h2>
    @if ($contributionRows === [])
        <div class="empty-note">Belum ada setoran tercatat.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 17%;">Tanggal</th>
                    <th style="width: 18%;">Penyetor</th>
                    <th class="num" style="width: 18%;">Jumlah</th>
                    <th style="width: 29%;">Catatan</th>
                    <th style="width: 18%;">Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($contributionRows as $cRow)
                    <tr>
                        <td>{{ $cRow['date_fmt'] }}</td>
                        <td>{{ $cRow['contributor_name'] }}</td>
                        <td class="num">{{ $cRow['amount_fmt'] }}</td>
                        <td>{{ $cRow['note'] }}</td>
                        <td>{{ $cRow['recorder_name'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
