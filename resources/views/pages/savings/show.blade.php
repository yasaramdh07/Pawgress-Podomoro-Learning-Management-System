@php
    $need = $summary['need_to_save'];
    $itemsTotal = $summary['items_total'];
    $meSummary = $summary['per_person'][$me->id] ?? [
        'obligation' => 0,
        'contributed' => 0,
        'remaining' => 0,
        'excess' => 0,
        'bar_percent' => 0,
    ];
    $partnerSummary = ($partner && isset($summary['per_person'][$partner->id]))
        ? $summary['per_person'][$partner->id]
        : [
            'obligation' => 0,
            'contributed' => 0,
            'remaining' => 0,
            'excess' => 0,
            'bar_percent' => 0,
        ];

    $meSeg = (int) ($summary['bar_segments'][$me->id] ?? 0);
    $partnerSeg = $partner ? (int) ($summary['bar_segments'][$partner->id] ?? 0) : 0;
    $remainSeg = (int) ($summary['remain_segment'] ?? max(0, 100 - $meSeg - $partnerSeg));

    $contribFormErrorMode = old('_contrib_form');
    $requestedTab = (string) ($activeTab ?? request()->query('tab', ''));
    if ($contribFormErrorMode !== null) {
        $resolvedTab = 'contributions';
    } elseif (in_array($requestedTab, ['items', 'contributions', 'history'], true)) {
        $resolvedTab = $requestedTab;
    } else {
        $resolvedTab = 'items';
    }

    $todayStr = jkt_today()->format('Y-m-d');
    $maxContribDateStr = jkt_today()->addYear()->format('Y-m-d');

    $createOpen = $contribFormErrorMode === 'create' && $errors->any();
    $editOpen = $contribFormErrorMode === 'edit' && $errors->any();
    $failedEditId = $editOpen ? (int) old('_contrib_id', 0) : 0;
    $failedEditModel = $failedEditId > 0 ? $contributions->firstWhere('id', $failedEditId) : null;
    $editFormAction = $failedEditModel
        ? route('savings.contributions.update', [$goal, $failedEditModel])
        : route('savings.contributions.store', $goal);

    $createUserId = $createOpen ? (int) old('user_id', $me->id) : (int) $me->id;
    $editUserId = $editOpen ? (int) old('user_id', $me->id) : (int) $me->id;

    $meCount = (int) ($contributionCounts[$me->id] ?? 0);
    $partnerCount = $partner ? (int) ($contributionCounts[$partner->id] ?? 0) : 0;

    $assetV = fn (string $path) => asset($path) . '?v=' . (is_file(public_path($path)) ? filemtime(public_path($path)) : '0');
@endphp

<x-layouts.app :title="$goal->title">
    <div class="d-flex flex-column gap-4" data-px-savings-detail>
        @if (! empty($versionConflict))
            <div class="px-version-conflict-banner" role="alert">
                <div class="d-flex align-items-start gap-2 flex-grow-1 min-w-0">
                    <x-px.icon name="warning" :size="16" style="color: var(--coral);" />
                    <div>
                        <strong>Konflik perubahan</strong>
                        <p class="m-0">{{ $conflictMessage ?? 'Data ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.' }}</p>
                    </div>
                </div>
                <x-px.button :href="route('savings.show', ['goal' => $goal, 'tab' => $resolvedTab])" variant="lav">
                    Muat ulang
                </x-px.button>
            </div>
        @endif

        {{-- Header target + Menu titik tiga (desain-fase4.md 4.3) --}}
        <div class="d-flex flex-column gap-2">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <x-px.button :href="route('savings.index')" variant="ghost">
                    &lt; Celengan
                </x-px.button>

                <div class="d-flex align-items-center gap-2">
                    <x-px.button :href="route('savings.edit', $goal)" variant="lav">
                        Ubah
                    </x-px.button>

                    <details class="px-dots-menu">
                        <summary class="px-dots-menu__btn" aria-label="Menu opsi target">
                            <x-px.icon name="dots" :size="16" />
                        </summary>
                        <div class="px-dots-menu__panel">
                            <a href="{{ route('savings.edit', $goal) }}" class="px-dots-menu__item">
                                <x-px.icon name="edit" :size="16" />
                                <span>Ubah target</span>
                            </a>

                            @if ($goal->status === \App\Models\SavingsGoal::STATUS_ARCHIVED)
                                <form method="POST" action="{{ route('savings.unarchive', $goal) }}">
                                    @csrf
                                    <button type="submit" class="px-dots-menu__item">
                                        <x-px.icon name="undo" :size="16" />
                                        <span>Aktifkan kembali</span>
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('savings.archive', $goal) }}">
                                    @csrf
                                    <button type="submit" class="px-dots-menu__item">
                                        <x-px.icon name="archive" :size="16" />
                                        <span>Arsipkan</span>
                                    </button>
                                </form>
                            @endif

                            <button
                                id="btn-del-savings-goal-{{ $goal->id }}"
                                type="button"
                                class="px-dots-menu__item px-dots-menu__item--danger"
                                data-px-modal-open="del-savings-goal-{{ $goal->id }}"
                            >
                                <x-px.icon name="trash" :size="16" />
                                <span>Hapus target</span>
                            </button>
                        </div>
                    </details>
                </div>
            </div>

            <x-px.card>
                <div class="d-flex flex-column gap-2">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <x-px.icon :name="$goal->categoryIcon()" :size="16" />
                            <h2 class="px-page-title m-0">{{ $goal->title }}</h2>
                        </div>

                        @if ($goal->status === \App\Models\SavingsGoal::STATUS_ACHIEVED)
                            <x-px.badge variant="done" icon="check">Tercapai</x-px.badge>
                        @elseif ($goal->status === \App\Models\SavingsGoal::STATUS_ARCHIVED)
                            <x-px.badge variant="private" icon="archive">Arsip</x-px.badge>
                        @elseif ($isOverdue)
                            <x-px.badge variant="urgent" icon="alert">Lewat deadline</x-px.badge>
                        @else
                            <x-px.badge variant="info" icon="target">Aktif</x-px.badge>
                        @endif
                    </div>

                    <div class="px-caption">
                        {{ $goal->categoryLabel() }}
                        @if ($goal->activity_date)
                            · Kegiatan: {{ $goal->activity_date->locale('id')->translatedFormat('j M Y') }}
                        @endif
                        @if ($goal->deadline)
                            · Deadline: {{ $goal->deadline->locale('id')->translatedFormat('j M Y') }}
                        @endif
                    </div>

                    @if (filled($goal->note))
                        <p class="px-prose m-0">{{ $goal->note }}</p>
                    @endif
                </div>
            </x-px.card>
        </div>

        {{-- Dialog Wabul sesuai kondisi (desain-fase4.md bagian 6) --}}
        <x-px.dialog
            name="Wabul"
            :mood="$wabulDialog['mood']"
            :float="$wabulDialog['mood'] === 'excited'"
        >
            {{ $wabulDialog['text'] }}
        </x-px.dialog>

        @if (in_array('deadline_after_activity', $warnings, true))
            <div class="px-savings-warn" role="status">
                <x-px.icon name="warning" :size="16" />
                <span>Deadline setelah tanggal kegiatan. Yakin?</span>
            </div>
        @endif

        {{-- 4 Kartu angka (desain-fase4.md 3.4) --}}
        <div class="px-stat-grid">
            <div class="px-stat-tile">
                <span class="px-stat-tile__label">Target</span>
                <div class="px-stat-tile__value">
                    @if ($summary['target'] !== null)
                        <x-px.money :amount="$summary['target']" size="lg" />
                    @else
                        <span class="px-caption">Belum diatur</span>
                    @endif
                </div>
            </div>

            <div class="px-stat-tile">
                <span class="px-stat-tile__label">Terkumpul</span>
                <div class="px-stat-tile__value">
                    <x-px.money :amount="$summary['collected']" size="lg" />
                </div>
            </div>

            <div class="px-stat-tile">
                <span class="px-stat-tile__label">Sisa</span>
                <div class="px-stat-tile__value">
                    @if ($summary['remaining'] !== null)
                        @if ($summary['excess'] > 0)
                            <div class="d-flex flex-column align-items-end">
                                <x-px.money :amount="0" size="lg" />
                                <span class="px-caption" style="color: var(--mint);">
                                    lebih <x-px.money :amount="$summary['excess']" size="sm" />
                                </span>
                            </div>
                        @else
                            <x-px.money :amount="$summary['remaining']" size="lg" />
                        @endif
                    @else
                        <span class="px-caption">—</span>
                    @endif
                </div>
            </div>

            <div class="px-stat-tile">
                <span class="px-stat-tile__label">Perlu setor</span>
                <div class="px-stat-tile__value">
                    @if ($need['state'] === 'no_deadline' || ($goal->deadline === null && $need['state'] === 'no_target'))
                        <div class="d-flex flex-column align-items-end gap-1">
                            <span class="px-caption">Deadline belum diatur.</span>
                            <a href="{{ route('savings.edit', $goal) }}" class="px-caption">Atur</a>
                        </div>
                    @elseif ($need['state'] === 'overdue')
                        <span class="px-caption" style="color: var(--coral);">
                            Lewat deadline, sisa <x-px.money :amount="$need['remaining']" size="sm" />.
                        </span>
                    @elseif ($need['state'] === 'done')
                        <span class="px-caption" style="color: var(--mint);">Target terpenuhi</span>
                    @elseif ($need['state'] === 'ok' && $need['amount'] !== null)
                        <div class="d-flex flex-column align-items-end">
                            <x-px.money :amount="$need['amount']" size="lg" />
                            <span class="px-caption">
                                per {{ $need['unit'] === 'week' ? 'minggu' : 'bulan' }} ({{ $need['periods'] }} {{ $need['unit'] === 'week' ? 'mgg' : 'bln' }})
                            </span>
                        </div>
                    @else
                        <span class="px-caption">—</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bar progres bertumpuk + legenda (desain-fase4.md 3.3) --}}
        @if ($summary['target'] !== null)
            <x-px.card title="Progres Tabungan">
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div
                            class="px-savings-bar px-savings-bar--lg flex-grow-1"
                            role="progressbar"
                            aria-label="Progres total {{ $goal->title }}: {{ (int) $summary['progress_percent'] }} persen"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ (int) $summary['progress_percent'] }}"
                        >
                            <span class="px-savings-bar__me" style="width: {{ $meSeg }}%;"></span>
                            <span class="px-savings-bar__partner" style="width: {{ $partnerSeg }}%;"></span>
                            <span class="px-savings-bar__remain" style="width: {{ $remainSeg }}%;"></span>
                        </div>

                        <div class="d-flex align-items-baseline gap-2 flex-shrink-0">
                            <strong>{{ $summary['progress_percent'] }}%</strong>
                            @if ($summary['excess'] > 0)
                                <span class="px-caption" style="color: var(--mint);">
                                    lebih <x-px.money :amount="$summary['excess']" size="sm" />
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="px-savings-legend">
                        <div class="px-savings-legend__row">
                            <span>
                                <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                                <strong>Kamu ({{ $me->name }})</strong>
                            </span>
                            <x-px.money :amount="$meSummary['contributed']" size="sm" />
                        </div>

                        @if ($partner)
                            <div class="px-savings-legend__row">
                                <span>
                                    <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                    <strong>{{ $partner->name }}</strong>
                                </span>
                                <x-px.money :amount="$partnerSummary['contributed']" size="sm" />
                            </div>
                        @endif

                        <div class="px-savings-legend__row">
                            <span class="px-caption">
                                <i class="px-swatch px-swatch--remain" aria-hidden="true"></i>
                                Belum terkumpul
                            </span>
                            <x-px.money :amount="$summary['remaining'] ?? 0" size="sm" />
                        </div>
                    </div>
                </div>
            </x-px.card>
        @endif

        {{-- Ringkasan per orang dengan bar (desain-fase4.md 4.3) --}}
        <x-px.card title="Per Orang">
            <div class="row g-3">
                <div class="col-12 col-md-6 d-flex flex-column gap-2">
                    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                        <span>
                            <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                            <strong>Kamu ({{ $me->name }})</strong>
                        </span>
                        <div>
                            <x-px.money :amount="$meSummary['contributed']" size="sm" />
                            <span class="px-caption">/</span>
                            <x-px.money :amount="$meSummary['obligation']" size="sm" />
                        </div>
                    </div>

                    <div
                        class="px-person-bar"
                        role="img"
                        aria-label="Setoran Kamu {{ \App\Support\Money::format($meSummary['contributed']) }} dari kewajiban {{ \App\Support\Money::format($meSummary['obligation']) }}"
                    >
                        <span class="px-person-bar__fill px-person-bar__fill--me" style="width: {{ (int) $meSummary['bar_percent'] }}%;"></span>
                    </div>

                    <div class="d-flex justify-content-between gap-2 px-caption">
                        @if ($meSummary['excess'] > 0)
                            <span style="color: var(--mint);">lebih <x-px.money :amount="$meSummary['excess']" size="sm" /></span>
                        @elseif ($meSummary['remaining'] > 0)
                            <span>Sisa <x-px.money :amount="$meSummary['remaining']" size="sm" /></span>
                        @elseif ($meSummary['obligation'] > 0)
                            <span style="color: var(--mint);">Kewajiban terpenuhi</span>
                        @else
                            <span>Belum ada kewajiban</span>
                        @endif

                        @if ($meSummary['progress_percent'] !== null)
                            <span>{{ $meSummary['progress_percent'] }}%</span>
                        @endif
                    </div>
                </div>

                @if ($partner)
                    <div class="col-12 col-md-6 d-flex flex-column gap-2">
                        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                            <span>
                                <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                <strong>{{ $partner->name }}</strong>
                            </span>
                            <div>
                                <x-px.money :amount="$partnerSummary['contributed']" size="sm" />
                                <span class="px-caption">/</span>
                                <x-px.money :amount="$partnerSummary['obligation']" size="sm" />
                            </div>
                        </div>

                        <div
                            class="px-person-bar"
                            role="img"
                            aria-label="Setoran {{ $partner->name }} {{ \App\Support\Money::format($partnerSummary['contributed']) }} dari kewajiban {{ \App\Support\Money::format($partnerSummary['obligation']) }}"
                        >
                            <span class="px-person-bar__fill px-person-bar__fill--partner" style="width: {{ (int) $partnerSummary['bar_percent'] }}%;"></span>
                        </div>

                        <div class="d-flex justify-content-between gap-2 px-caption">
                            @if ($partnerSummary['excess'] > 0)
                                <span style="color: var(--mint);">lebih <x-px.money :amount="$partnerSummary['excess']" size="sm" /></span>
                            @elseif ($partnerSummary['remaining'] > 0)
                                <span>Sisa <x-px.money :amount="$partnerSummary['remaining']" size="sm" /></span>
                            @elseif ($partnerSummary['obligation'] > 0)
                                <span style="color: var(--mint);">Kewajiban terpenuhi</span>
                            @else
                                <span>Belum ada kewajiban</span>
                            @endif

                            @if ($partnerSummary['progress_percent'] !== null)
                                <span>{{ $partnerSummary['progress_percent'] }}%</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </x-px.card>

        {{-- Tab Keperluan / Setoran / Riwayat (desain-fase4.md 4.3 & 10) --}}
        <div class="d-flex flex-column gap-3">
            <div class="px-chips" role="tablist" aria-label="Rincian celengan">
                <button
                    id="tab-savings-items"
                    type="button"
                    class="px-chip {{ $resolvedTab === 'items' ? 'is-active' : '' }}"
                    role="tab"
                    data-px-tab="items"
                    aria-selected="{{ $resolvedTab === 'items' ? 'true' : 'false' }}"
                    aria-controls="panel-savings-items"
                    tabindex="{{ $resolvedTab === 'items' ? '0' : '-1' }}"
                >
                    <x-px.icon name="checklist" :size="16" />
                    <span>Keperluan ({{ count($summary['items']) }})</span>
                </button>

                <button
                    id="tab-savings-contributions"
                    type="button"
                    class="px-chip {{ $resolvedTab === 'contributions' ? 'is-active' : '' }}"
                    role="tab"
                    data-px-tab="contributions"
                    aria-selected="{{ $resolvedTab === 'contributions' ? 'true' : 'false' }}"
                    aria-controls="panel-savings-contributions"
                    tabindex="{{ $resolvedTab === 'contributions' ? '0' : '-1' }}"
                >
                    <x-px.icon name="coin" :size="16" />
                    <span>Setoran ({{ $contributions->count() }})</span>
                </button>

                <button
                    id="tab-savings-history"
                    type="button"
                    class="px-chip {{ $resolvedTab === 'history' ? 'is-active' : '' }}"
                    role="tab"
                    data-px-tab="history"
                    aria-selected="{{ $resolvedTab === 'history' ? 'true' : 'false' }}"
                    aria-controls="panel-savings-history"
                    tabindex="{{ $resolvedTab === 'history' ? '0' : '-1' }}"
                >
                    <x-px.icon name="clock" :size="16" />
                    <span>Riwayat ({{ count($activityLogs) }})</span>
                </button>
            </div>

            {{-- PANEL 1: KEPERLUAN --}}
            <div
                id="panel-savings-items"
                class="px-savings-tabpanel"
                role="tabpanel"
                aria-labelledby="tab-savings-items"
                @if ($resolvedTab !== 'items') hidden @endif
            >
                <x-px.card title="Daftar Keperluan">
                    <x-slot:actions>
                        <x-px.button :href="route('savings.edit', $goal)" variant="lav" icon="plus">
                            Kelola keperluan
                        </x-px.button>
                    </x-slot:actions>

                    @if ($summary['items'] === [])
                        <div class="px-empty py-3">
                            <p class="px-prose m-0">
                                Belum ada rincian keperluan.
                                @if ($summary['target_source'] === 'manual' && $summary['target'] !== null)
                                    Target memakai nominal manual (<x-px.money :amount="$summary['target']" size="sm" />) dibagi 50:50.
                                @endif
                            </p>
                            <x-px.button :href="route('savings.edit', $goal)" variant="lav" icon="plus">
                                Tambah keperluan
                            </x-px.button>
                        </div>
                    @else
                        <table class="px-resp-table">
                            <thead>
                                <tr>
                                    <th scope="col">Keperluan</th>
                                    <th scope="col" class="is-num">Perkiraan</th>
                                    <th scope="col" class="is-num">Aktual</th>
                                    <th scope="col" class="is-num">Selisih</th>
                                    <th scope="col">Penanggung &amp; bagian</th>
                                    <th scope="col" class="is-num">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($summary['items'] as $row)
                                    @php
                                        $mePart = (int) ($row['portions'][$me->id] ?? 0);
                                        $partnerPart = $partner ? (int) ($row['portions'][$partner->id] ?? 0) : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-resp-table__primary" data-label="Keperluan">
                                            <strong>{{ $row['name'] }}</strong>
                                        </td>

                                        <td class="is-num" data-label="Perkiraan">
                                            @if ($row['has_estimate'])
                                                <x-px.money :amount="$row['estimated']" size="sm" />
                                            @else
                                                <x-px.badge variant="private" icon="clock">belum ada perkiraan</x-px.badge>
                                            @endif
                                        </td>

                                        <td class="is-num" data-label="Aktual">
                                            @if ($row['actual'] !== null)
                                                <x-px.money :amount="$row['actual']" size="sm" />
                                            @else
                                                <span class="px-caption">—</span>
                                            @endif
                                        </td>

                                        <td class="is-num" data-label="Selisih">
                                            @if ($row['variance'] !== null)
                                                @if ($row['variance'] > 0)
                                                    <x-px.money :amount="$row['variance']" size="sm" prefix="+" />
                                                @elseif ($row['variance'] < 0)
                                                    <x-px.money :amount="abs($row['variance'])" size="sm" prefix="-" />
                                                @else
                                                    <x-px.money :amount="0" size="sm" />
                                                @endif
                                            @else
                                                <span class="px-caption">—</span>
                                            @endif
                                        </td>

                                        <td data-label="Penanggung">
                                            <div class="d-flex flex-column gap-1">
                                                <span class="px-caption">{{ $row['share_label'] }}</span>
                                                @if ($row['has_estimate'])
                                                    <div class="d-flex flex-wrap gap-2">
                                                        @if ($mePart > 0)
                                                            <span class="px-caption">
                                                                <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                                                                Kamu <x-px.money :amount="$mePart" size="sm" />
                                                            </span>
                                                        @endif
                                                        @if ($partner && $partnerPart > 0)
                                                            <span class="px-caption">
                                                                <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                                                {{ $partner->name }} <x-px.money :amount="$partnerPart" size="sm" />
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="is-num" data-label="Aksi">
                                            <form
                                                method="POST"
                                                action="{{ route('savings.items.destroy', [$goal, $row['id']]) }}"
                                                class="d-inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <x-px.button type="submit" variant="ghost" icon="trash" aria-label="Hapus keperluan {{ $row['name'] }}">
                                                    Hapus
                                                </x-px.button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="px-resp-table__primary" data-label="Total">
                                        <strong>Total</strong>
                                    </td>
                                    <td class="is-num" data-label="Total perkiraan">
                                        <x-px.money :amount="$itemsTotal['estimated']" size="sm" />
                                    </td>
                                    <td class="is-num" data-label="Total aktual">
                                        @if ($itemsTotal['actual'] !== null)
                                            <x-px.money :amount="$itemsTotal['actual']" size="sm" />
                                        @else
                                            <span class="px-caption">—</span>
                                        @endif
                                    </td>
                                    <td class="is-num" data-label="Total selisih">
                                        @if ($itemsTotal['variance'] !== null)
                                            @if ($itemsTotal['variance'] > 0)
                                                <x-px.money :amount="$itemsTotal['variance']" size="sm" prefix="+" />
                                            @elseif ($itemsTotal['variance'] < 0)
                                                <x-px.money :amount="abs($itemsTotal['variance'])" size="sm" prefix="-" />
                                            @else
                                                <x-px.money :amount="0" size="sm" />
                                            @endif
                                        @else
                                            <span class="px-caption">—</span>
                                        @endif
                                    </td>
                                    <td data-label="Total bagian">
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="px-caption">
                                                <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                                                Kamu <x-px.money :amount="$itemsTotal['portions'][$me->id] ?? 0" size="sm" />
                                            </span>
                                            @if ($partner)
                                                <span class="px-caption">
                                                    <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                                    {{ $partner->name }} <x-px.money :amount="$itemsTotal['portions'][$partner->id] ?? 0" size="sm" />
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="is-num" data-label=""></td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </x-px.card>
            </div>

            {{-- PANEL 2: SETORAN (desain-fase4.md 3.6 & 4.3) --}}
            <div
                id="panel-savings-contributions"
                class="px-savings-tabpanel"
                role="tabpanel"
                aria-labelledby="tab-savings-contributions"
                @if ($resolvedTab !== 'contributions') hidden @endif
            >
                <x-px.card title="Daftar Setoran">
                    <div class="d-flex flex-column gap-3">
                        <div class="px-contrib-head-summary">
                            <div class="d-flex align-items-baseline justify-content-between gap-2">
                                <span>
                                    <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                                    <strong>Kamu ({{ $me->name }})</strong>
                                    <span class="px-caption">· {{ $meCount }}x</span>
                                </span>
                                <x-px.money :amount="$meSummary['contributed']" size="sm" />
                            </div>

                            @if ($partner)
                                <div class="d-flex align-items-baseline justify-content-between gap-2">
                                    <span>
                                        <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                        <strong>{{ $partner->name }}</strong>
                                        <span class="px-caption">· {{ $partnerCount }}x</span>
                                    </span>
                                    <x-px.money :amount="$partnerSummary['contributed']" size="sm" />
                                </div>
                            @endif
                        </div>

                        @if ($contributions->isEmpty())
                            <div class="px-empty py-3">
                                <p class="px-prose m-0">Belum ada setoran tercatat.</p>
                                <x-px.button
                                    id="btn-empty-add-contrib"
                                    type="button"
                                    icon="plus"
                                    data-px-modal-open="modal-create-contribution"
                                >
                                    Catat setoran
                                </x-px.button>
                            </div>
                        @else
                            <div class="px-contrib-list">
                                @foreach ($contributions as $contrib)
                                    @php
                                        $contributor = $contrib->contributor;
                                        $recorder = $contrib->recorder;
                                        $contribName = $contributor?->name ?? ($names[$contrib->user_id] ?? 'Pengguna');
                                        $recorderName = $recorder?->name ?? ($names[$contrib->created_by] ?? 'Pengguna');
                                        $avatarSrc = $contributor?->avatarUrl() ?? '/assets/brand/logo-icon.svg';
                                        $dateIso = $contrib->contributed_on?->format('Y-m-d') ?? $todayStr;
                                        $dateHuman = $contrib->contributed_on?->locale('id')->translatedFormat('j M Y') ?? $dateIso;
                                        $recordedByOther = (int) $contrib->created_by !== (int) $contrib->user_id;
                                        $updateUrl = route('savings.contributions.update', [$goal, $contrib]);
                                    @endphp

                                    <div class="px-contrib-row">
                                        <button
                                            id="btn-contrib-row-{{ $contrib->id }}"
                                            type="button"
                                            class="px-contrib-row__main"
                                            data-px-edit-contrib
                                            data-contrib-id="{{ $contrib->id }}"
                                            data-update-url="{{ $updateUrl }}"
                                            data-user-id="{{ $contrib->user_id }}"
                                            data-amount="{{ $contrib->amount }}"
                                            data-date="{{ $dateIso }}"
                                            data-note="{{ $contrib->note ?? '' }}"
                                            data-lock-version="{{ $contrib->lock_version }}"
                                            aria-label="Ubah setoran {{ $contribName }} {{ \App\Support\Money::format($contrib->amount) }}"
                                        >
                                            <span class="px-contrib-row__who">
                                                <img
                                                    src="{{ $avatarSrc }}"
                                                    alt="Foto {{ $contribName }}"
                                                    width="24"
                                                    height="24"
                                                    class="px-avatar-24"
                                                >
                                                <span class="px-contrib-row__meta">
                                                    <span>
                                                        <strong>{{ (int) $contrib->user_id === (int) $me->id ? 'Kamu' : $contribName }}</strong>
                                                        <span class="px-caption">· {{ $dateHuman }}</span>
                                                    </span>

                                                    @if (filled($contrib->note))
                                                        <span class="px-contrib-row__note" title="{{ $contrib->note }}">{{ $contrib->note }}</span>
                                                    @endif

                                                    @if ($recordedByOther)
                                                        <span class="px-caption">dicatat oleh {{ $recorderName }}</span>
                                                    @endif
                                                </span>
                                            </span>

                                            <span class="px-contrib-row__amount">
                                                <x-px.money :amount="$contrib->amount" />
                                            </span>
                                        </button>

                                        <details class="px-dots-menu flex-shrink-0">
                                            <summary class="px-dots-menu__btn" aria-label="Menu setoran {{ $contribName }}">
                                                <x-px.icon name="dots" :size="16" />
                                            </summary>
                                            <div class="px-dots-menu__panel">
                                                <button
                                                    type="button"
                                                    class="px-dots-menu__item"
                                                    data-px-edit-contrib
                                                    data-contrib-id="{{ $contrib->id }}"
                                                    data-update-url="{{ $updateUrl }}"
                                                    data-user-id="{{ $contrib->user_id }}"
                                                    data-amount="{{ $contrib->amount }}"
                                                    data-date="{{ $dateIso }}"
                                                    data-note="{{ $contrib->note ?? '' }}"
                                                    data-lock-version="{{ $contrib->lock_version }}"
                                                >
                                                    <x-px.icon name="edit" :size="16" />
                                                    <span>Ubah</span>
                                                </button>

                                                <form method="POST" action="{{ route('savings.contributions.destroy', [$goal, $contrib]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-dots-menu__item px-dots-menu__item--danger">
                                                        <x-px.icon name="trash" :size="16" />
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-px.card>
            </div>

            {{-- PANEL 3: RIWAYAT (desain-fase4.md 4.3) --}}
            <div
                id="panel-savings-history"
                class="px-savings-tabpanel"
                role="tabpanel"
                aria-labelledby="tab-savings-history"
                @if ($resolvedTab !== 'history') hidden @endif
            >
                <x-px.card title="Riwayat Perubahan">
                    @if ($activityLogs === [])
                        <div class="px-empty py-3">
                            <p class="px-prose m-0">Belum ada riwayat perubahan.</p>
                        </div>
                    @else
                        <div class="px-history-list">
                            @foreach ($activityLogs as $entry)
                                @php
                                    /** @var \App\Models\SavingsActivityLog $log */
                                    $log = $entry['log'];
                                    $actor = $log->actor;
                                    $actorName = $actor?->name ?? ($names[$log->user_id] ?? 'Pengguna');
                                    $actorAvatar = $actor?->avatarUrl() ?? '/assets/brand/logo-icon.svg';
                                    $timeWib = $log->created_at
                                        ? jkt($log->created_at)->locale('id')->translatedFormat('j M Y, H:i') . ' WIB'
                                        : '-';
                                @endphp
                                <div class="px-history-item">
                                    <div class="px-history-item__body">
                                        <img
                                            src="{{ $actorAvatar }}"
                                            alt="Foto {{ $actorName }}"
                                            width="24"
                                            height="24"
                                            class="px-avatar-24 mt-1"
                                        >
                                        <div class="d-flex flex-column min-w-0">
                                            <span class="px-prose m-0">{{ $log->summary }}</span>
                                            <span class="px-caption">{{ $timeWib }}</span>
                                        </div>
                                    </div>

                                    @if ($entry['restore_url'])
                                        <form method="POST" action="{{ $entry['restore_url'] }}">
                                            @csrf
                                            <input type="hidden" name="tab" value="history">
                                            <x-px.button type="submit" variant="lav" icon="undo" aria-label="{{ $entry['restore_label'] }}">
                                                Pulihkan
                                            </x-px.button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-px.card>
            </div>
        </div>

        {{-- Bilah aksi bawah (desain-fase4.md 4.3, mengikuti tumpukan bawah) --}}
        <div class="px-savings-action-bar" data-px-bottom-bar>
            <div class="px-savings-action-bar__inner">
                <x-px.button
                    id="btn-open-create-contrib"
                    type="button"
                    icon="plus"
                    class="px-savings-action-bar__primary"
                    data-px-modal-open="modal-create-contribution"
                >
                    Catat setoran
                </x-px.button>
            </div>
        </div>
    </div>

    {{-- Modal Catat Setoran (penuh di HP, tombol simpan selalu terlihat — desain-fase4.md 4.4) --}}
    <x-px.modal
        id="modal-create-contribution"
        title="Catat Setoran"
        :open="$createOpen"
        :sheet-mobile="true"
    >
        <form
            id="form-create-contribution"
            method="POST"
            action="{{ route('savings.contributions.store', $goal) }}"
            class="d-flex flex-column gap-3"
            data-px-contrib-form
        >
            @csrf
            <input type="hidden" name="_contrib_form" value="create">
            <input type="hidden" name="user_id" value="{{ $createUserId }}" data-px-contrib-user-input>

            <div class="px-field">
                <span class="px-label">Penyetor</span>
                <div class="px-chips" role="group" aria-label="Pilih penyetor">
                    <button
                        type="button"
                        class="px-chip {{ $createUserId === (int) $me->id ? 'is-active' : '' }}"
                        aria-pressed="{{ $createUserId === (int) $me->id ? 'true' : 'false' }}"
                        data-px-contrib-user-chip="{{ $me->id }}"
                    >
                        Kamu
                    </button>

                    @if ($partner)
                        <button
                            type="button"
                            class="px-chip {{ $createUserId === (int) $partner->id ? 'is-active' : '' }}"
                            aria-pressed="{{ $createUserId === (int) $partner->id ? 'true' : 'false' }}"
                            data-px-contrib-user-chip="{{ $partner->id }}"
                        >
                            {{ $partner->name }}
                        </button>
                    @endif
                </div>
                @if ($createOpen)
                    @error('user_id')
                        <div class="px-error" role="alert">
                            <x-px.icon name="alert" :size="16" />
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                @endif
            </div>

            <x-px.money-input
                id="create-contrib-amount"
                name="amount"
                label="Jumlah setoran"
                :value="$createOpen ? old('amount') : null"
                :error="$createOpen ? $errors->first('amount') : null"
                required
                data-px-modal-focus
            />

            <x-px.input
                id="create-contrib-date"
                name="contributed_on"
                type="date"
                label="Tanggal setoran"
                :value="$createOpen ? old('contributed_on', $todayStr) : $todayStr"
                :error="$createOpen ? $errors->first('contributed_on') : null"
                max="{{ $maxContribDateStr }}"
                required
            />

            <x-px.input
                id="create-contrib-note"
                name="note"
                label="Catatan (opsional)"
                placeholder="Contoh: Sisihan uang jajan minggu ini"
                :value="$createOpen ? old('note') : null"
                :error="$createOpen ? $errors->first('note') : null"
            />
        </form>

        <x-slot:footer>
            <x-px.button type="button" variant="ghost" data-px-modal-close>
                Batal
            </x-px.button>
            <x-px.button type="submit" form="form-create-contribution" icon="check">
                Simpan setoran
            </x-px.button>
        </x-slot:footer>
    </x-px.modal>

    {{-- Modal Ubah Setoran (penuh di HP, tombol simpan selalu terlihat) --}}
    <x-px.modal
        id="modal-edit-contribution"
        title="Ubah Setoran"
        :open="$editOpen"
        :sheet-mobile="true"
    >
        <form
            id="form-edit-contribution"
            method="POST"
            action="{{ $editFormAction }}"
            class="d-flex flex-column gap-3"
            data-px-contrib-form
        >
            @csrf
            @method('PATCH')
            <input type="hidden" name="_contrib_form" value="edit">
            <input type="hidden" name="_contrib_id" value="{{ $editOpen ? old('_contrib_id') : '' }}">
            <input type="hidden" name="lock_version" value="{{ $editOpen ? old('lock_version', 0) : 0 }}">
            <input type="hidden" name="user_id" value="{{ $editUserId }}" data-px-contrib-user-input>

            <div class="px-field">
                <span class="px-label">Penyetor</span>
                <div class="px-chips" role="group" aria-label="Pilih penyetor">
                    <button
                        type="button"
                        class="px-chip {{ $editUserId === (int) $me->id ? 'is-active' : '' }}"
                        aria-pressed="{{ $editUserId === (int) $me->id ? 'true' : 'false' }}"
                        data-px-contrib-user-chip="{{ $me->id }}"
                    >
                        Kamu
                    </button>

                    @if ($partner)
                        <button
                            type="button"
                            class="px-chip {{ $editUserId === (int) $partner->id ? 'is-active' : '' }}"
                            aria-pressed="{{ $editUserId === (int) $partner->id ? 'true' : 'false' }}"
                            data-px-contrib-user-chip="{{ $partner->id }}"
                        >
                            {{ $partner->name }}
                        </button>
                    @endif
                </div>
                @if ($editOpen)
                    @error('user_id')
                        <div class="px-error" role="alert">
                            <x-px.icon name="alert" :size="16" />
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                @endif
            </div>

            <x-px.money-input
                id="edit-contrib-amount"
                name="amount"
                label="Jumlah setoran"
                :value="$editOpen ? old('amount') : null"
                :error="$editOpen ? $errors->first('amount') : null"
                required
            />

            <x-px.input
                id="edit-contrib-date"
                name="contributed_on"
                type="date"
                label="Tanggal setoran"
                :value="$editOpen ? old('contributed_on', $todayStr) : $todayStr"
                :error="$editOpen ? $errors->first('contributed_on') : null"
                max="{{ $maxContribDateStr }}"
                required
            />

            <x-px.input
                id="edit-contrib-note"
                name="note"
                label="Catatan (opsional)"
                placeholder="Contoh: Sisihan uang jajan minggu ini"
                :value="$editOpen ? old('note') : null"
                :error="$editOpen ? $errors->first('note') : null"
            />
        </form>

        <x-slot:footer>
            <x-px.button type="button" variant="ghost" data-px-modal-close>
                Batal
            </x-px.button>
            <x-px.button type="submit" form="form-edit-contribution" icon="check">
                Simpan setoran
            </x-px.button>
        </x-slot:footer>
    </x-px.modal>

    <x-px.modal id="del-savings-goal-{{ $goal->id }}" title="Hapus target ini?">
        <p class="m-0">Hapus target ini? Setoran dan keperluannya ikut hilang. Agenda terkait juga dihapus.</p>
        <x-slot:footer>
            <x-px.button type="button" variant="ghost" data-px-modal-close data-px-modal-focus>
                Batal
            </x-px.button>
            <form method="POST" action="{{ route('savings.destroy', $goal) }}">
                @csrf
                @method('DELETE')
                <x-px.button type="submit" variant="danger" icon="trash">
                    Hapus target
                </x-px.button>
            </form>
        </x-slot:footer>
    </x-px.modal>

    <script src="{{ $assetV('assets/js/savings-detail.js') }}"></script>
</x-layouts.app>
