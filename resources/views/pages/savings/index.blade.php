<x-layouts.app title="Celengan">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="px-savings-notice flex-grow-1">
                <x-px.icon name="coin" :size="16" />
                <span>Celengan hanya mencatat. Uangnya tetap kalian simpan sendiri.</span>
            </div>

            <x-px.button :href="route('savings.create')" icon="plus" class="px-btn-mobile-full">
                Target baru
            </x-px.button>
        </div>

        <div class="px-chips" role="navigation" aria-label="Filter status celengan">
            @foreach (\App\Models\SavingsGoal::STATUSES as $statusKey => $statusLabel)
                @php
                    $chipIcon = match ($statusKey) {
                        \App\Models\SavingsGoal::STATUS_ACHIEVED => 'check',
                        \App\Models\SavingsGoal::STATUS_ARCHIVED => 'archive',
                        default => 'target',
                    };
                @endphp
                <x-px.chip
                    :href="route('savings.index', ['status' => $statusKey])"
                    :active="$currentStatus === $statusKey"
                    :icon="$chipIcon"
                >
                    {{ $statusLabel }}
                </x-px.chip>
            @endforeach
        </div>

        @if ($entries === [])
            <x-px.card>
                <div class="px-empty">
                    <x-px.wabul mood="happy" :size="112" :float="true" />
                    <p class="px-prose m-0">Belum ada target. Mulai dari satu tujuan.</p>
                    <x-px.button :href="route('savings.create')" icon="plus">
                        Target baru
                    </x-px.button>
                </div>
            </x-px.card>
        @else
            <div class="row g-3">
                @foreach ($entries as $entry)
                    @php
                        /** @var \App\Models\SavingsGoal $goal */
                        $goal = $entry['goal'];
                        $sum = $entry['summary'];
                        $isOverdue = $entry['is_overdue'];
                        $meSeg = (int) ($sum['bar_segments'][$me->id] ?? 0);
                        $partnerSeg = $partner ? (int) ($sum['bar_segments'][$partner->id] ?? 0) : 0;
                    @endphp
                    <div class="col-12 col-md-6">
                        <a href="{{ route('savings.show', $goal) }}" class="px-goal-card-link h-100">
                            <x-px.card class="h-100">
                                <div class="d-flex flex-column gap-3">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <x-px.icon :name="$goal->categoryIcon()" :size="16" />
                                            <strong class="px-prose m-0">{{ $goal->title }}</strong>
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
                                            · {{ $goal->activity_date->locale('id')->translatedFormat('j M Y') }}
                                        @endif
                                    </div>

                                    @if ($sum['target'] !== null)
                                        <div class="d-flex align-items-center gap-2">
                                            <div
                                                class="px-savings-bar flex-grow-1"
                                                role="progressbar"
                                                aria-label="Progres {{ $goal->title }}"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                                aria-valuenow="{{ (int) $sum['progress_percent'] }}"
                                            >
                                                <span class="px-savings-bar__me" style="width: {{ $meSeg }}%;"></span>
                                                <span class="px-savings-bar__partner" style="width: {{ $partnerSeg }}%;"></span>
                                            </div>
                                            <span class="px-caption flex-shrink-0">{{ $sum['progress_percent'] }}%</span>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                                            <div>
                                                <x-px.money :amount="$sum['collected']" size="sm" />
                                                <span class="px-caption">/</span>
                                                <x-px.money :amount="$sum['target']" size="sm" />
                                            </div>

                                            @if ($sum['need_to_save']['state'] === 'overdue')
                                                <span class="px-caption" style="color: var(--coral);">
                                                    Lewat deadline
                                                </span>
                                            @elseif ($sum['need_to_save']['state'] === 'ok' && $sum['need_to_save']['periods'])
                                                <span class="px-caption">
                                                    Sisa {{ $sum['need_to_save']['periods'] }} {{ $sum['need_to_save']['unit'] === 'week' ? 'minggu' : 'bulan' }}
                                                </span>
                                            @elseif ($goal->deadline === null)
                                                <span class="px-caption">Deadline belum diatur.</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                                            <div>
                                                <span class="px-caption">Terkumpul:</span>
                                                <x-px.money :amount="$sum['collected']" size="sm" />
                                            </div>
                                            <span class="px-caption">Target nominal belum diisi</span>
                                        </div>
                                    @endif
                                </div>
                            </x-px.card>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="px-fab" data-px-draggable="fab" data-px-drag-allow-button="1" title="Tambah target celengan">
        <x-px.button :href="route('savings.create')" icon="plus" aria-label="Tambah target celengan">
            Target
        </x-px.button>
    </div>
</x-layouts.app>
