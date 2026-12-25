@php
    $need = $summary['need_to_save'];
    $itemsTotal = $summary['items_total'];
    $meSummary = $summary['per_person'][$me->id] ?? ['obligation' => 0, 'contributed' => 0, 'remaining' => 0, 'excess' => 0];
    $partnerSummary = ($partner && isset($summary['per_person'][$partner->id]))
        ? $summary['per_person'][$partner->id]
        : ['obligation' => 0, 'contributed' => 0, 'remaining' => 0, 'excess' => 0];
@endphp

<x-layouts.app :title="$goal->title">
    <div class="d-flex flex-column gap-4">
        @if (! empty($versionConflict))
            <div class="px-version-conflict-banner" role="alert">
                <div class="d-flex align-items-start gap-2 flex-grow-1 min-w-0">
                    <x-px.icon name="warning" :size="16" style="color: var(--coral);" />
                    <div>
                        <strong>Konflik perubahan</strong>
                        <p class="m-0">{{ $conflictMessage ?? 'Data ini baru diubah pasangan. Muat ulang dulu supaya perubahanmu tidak menimpa.' }}</p>
                    </div>
                </div>
                <x-px.button :href="route('savings.show', $goal)" variant="lav">
                    Muat ulang
                </x-px.button>
            </div>
        @endif

        {{-- Header target --}}
        <div class="d-flex flex-column gap-2">
            <div class="px-actions-split justify-content-between">
                <x-px.button :href="route('savings.index')" variant="ghost">
                    &lt; Celengan
                </x-px.button>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-px.button :href="route('savings.edit', $goal)" variant="lav">
                        Ubah
                    </x-px.button>

                    @if ($goal->status === \App\Models\SavingsGoal::STATUS_ARCHIVED)
                        <form method="POST" action="{{ route('savings.unarchive', $goal) }}">
                            @csrf
                            <x-px.button type="submit" variant="ghost" icon="undo">
                                Aktifkan
                            </x-px.button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('savings.archive', $goal) }}">
                            @csrf
                            <x-px.button type="submit" variant="ghost" icon="archive">
                                Arsipkan
                            </x-px.button>
                        </form>
                    @endif

                    <x-px.button
                        id="btn-del-savings-goal-{{ $goal->id }}"
                        type="button"
                        variant="danger"
                        icon="trash"
                        class="px-action-danger"
                        data-px-modal-open="del-savings-goal-{{ $goal->id }}"
                    >
                        Hapus
                    </x-px.button>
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
                            <x-px.money :amount="$summary['excess']" size="sm" prefix="lebih " />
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
                            <span class="px-caption">per {{ $need['unit'] === 'week' ? 'minggu' : 'bulan' }}</span>
                        </div>
                    @else
                        <span class="px-caption">—</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Ringkasan kewajiban per orang --}}
        <x-px.card title="Kewajiban Per Orang">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="d-flex align-items-baseline justify-content-between gap-2">
                        <span>
                            <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                            <strong>Kamu ({{ $me->name }})</strong>
                        </span>
                        <x-px.money :amount="$meSummary['obligation']" />
                    </div>
                </div>

                @if ($partner)
                    <div class="col-12 col-md-6">
                        <div class="d-flex align-items-baseline justify-content-between gap-2">
                            <span>
                                <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                                <strong>{{ $partner->name }}</strong>
                            </span>
                            <x-px.money :amount="$partnerSummary['obligation']" />
                        </div>
                    </div>
                @endif
            </div>
        </x-px.card>

        {{-- Tab Keperluan (desain-fase4.md 3.7 & 4.3) --}}
        <div class="d-flex flex-column gap-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="px-chips" role="tablist" aria-label="Detail celengan">
                    <button type="button" class="px-chip is-active" role="tab" aria-selected="true">
                        <x-px.icon name="checklist" :size="16" />
                        <span>Keperluan ({{ count($summary['items']) }})</span>
                    </button>
                </div>

                <x-px.button :href="route('savings.edit', $goal)" variant="lav" icon="plus">
                    Kelola keperluan
                </x-px.button>
            </div>

            <x-px.card title="Daftar Keperluan">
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
    </div>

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
</x-layouts.app>
