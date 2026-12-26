@props([
    'chart',
    'compact' => false,
])

@php
    $me = $chart['segments']['me'];
    $partner = $chart['segments']['partner'];
    $remain = $chart['segments']['remain'];
    $hasPartner = ! empty($partner['label']);
    $borderFill = ! empty($chart['achieved']) ? 'var(--done)' : 'var(--ink)';
@endphp

<div class="d-flex flex-column gap-2">
    @if ($chart['has_target'])
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div
                class="flex-grow-1 min-w-0"
                role="img"
                aria-label="{{ $chart['aria_label'] }}"
            >
                <svg
                    class="px-svg-chart"
                    viewBox="{{ $compact ? '0 0 320 20' : $chart['view_box'] }}"
                    width="100%"
                    shape-rendering="crispEdges"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    @if ($compact)
                        <rect x="0" y="2" width="320" height="16" fill="{{ $borderFill }}" />
                        <rect x="2" y="4" width="316" height="12" fill="var(--remain)" />
                        @if ($me['width'] > 0)
                            <rect class="px-svg-bar-grow" x="{{ $me['x'] }}" y="4" width="{{ $me['width'] }}" height="12" fill="var(--me)" />
                        @endif
                        @if ($partner['width'] > 0)
                            <rect class="px-svg-bar-grow" x="{{ $partner['x'] }}" y="4" width="{{ $partner['width'] }}" height="12" fill="var(--partner)" />
                        @endif
                        @if ($remain['width'] > 0)
                            <rect x="{{ $remain['x'] }}" y="4" width="{{ $remain['width'] }}" height="12" fill="var(--remain)" />
                        @endif
                    @else
                        <rect x="0" y="2" width="320" height="28" fill="{{ $borderFill }}" />
                        <rect x="2" y="4" width="316" height="24" fill="var(--remain)" />
                        @if ($me['width'] > 0)
                            <rect class="px-svg-bar-grow" x="{{ $me['x'] }}" y="4" width="{{ $me['width'] }}" height="24" fill="var(--me)" />
                        @endif
                        @if ($partner['width'] > 0)
                            <rect class="px-svg-bar-grow" x="{{ $partner['x'] }}" y="4" width="{{ $partner['width'] }}" height="24" fill="var(--partner)" />
                        @endif
                        @if ($remain['width'] > 0)
                            <rect x="{{ $remain['x'] }}" y="4" width="{{ $remain['width'] }}" height="24" fill="var(--remain)" />
                        @endif
                    @endif
                </svg>
            </div>

            <div class="d-flex align-items-baseline gap-2 flex-shrink-0">
                <strong>{{ (int) $chart['progress_percent'] }}%</strong>
                @if (! $compact && $chart['excess'] > 0)
                    <span class="px-caption" style="color: var(--done);">
                        lebih <x-px.money :amount="$chart['excess']" size="sm" />
                    </span>
                @endif
            </div>
        </div>
    @else
        <div role="img" aria-label="{{ $chart['aria_label'] }}" class="px-savings-notice">
            <x-px.icon name="coin" :size="16" />
            <span>Target nominal belum diatur · Terkumpul <x-px.money :amount="$chart['collected']" size="sm" /></span>
        </div>
    @endif

    @if (! $compact)
        <dl class="px-savings-legend m-0">
            <div class="px-savings-legend__row">
                <dt class="m-0 fw-normal">
                    <i class="px-swatch px-swatch--me" aria-hidden="true"></i>
                    <strong>{{ $me['label'] }}</strong>
                </dt>
                <dd class="m-0">
                    <x-px.money :amount="$me['amount']" size="sm" />
                </dd>
            </div>

            @if ($hasPartner)
                <div class="px-savings-legend__row">
                    <dt class="m-0 fw-normal">
                        <i class="px-swatch px-swatch--partner" aria-hidden="true"></i>
                        <strong>{{ $partner['label'] }}</strong>
                    </dt>
                    <dd class="m-0">
                        <x-px.money :amount="$partner['amount']" size="sm" />
                    </dd>
                </div>
            @endif

            @if ($chart['has_target'])
                <div class="px-savings-legend__row">
                    <dt class="m-0 fw-normal px-caption">
                        <i class="px-swatch px-swatch--remain" aria-hidden="true"></i>
                        <span>{{ $remain['label'] }}</span>
                    </dt>
                    <dd class="m-0">
                        <x-px.money :amount="$remain['amount']" size="sm" />
                    </dd>
                </div>
            @endif
        </dl>
    @endif
</div>
