<?php

namespace App\Services\Savings;

use App\Support\Money;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Kalkulator Celengan: class murni tanpa akses database.
 *
 * Bentuk data masukan (array biasa):
 *  - item:        ['id' => int, 'name' => string, 'estimated' => ?int, 'actual' => ?int, 'shares' => [userId => percent]]
 *  - setoran:     ['user_id' => int, 'amount' => int]
 *  - userIds:     daftar ID dua pengguna aplikasi
 *
 * Aturan pembulatan: bagian tiap orang = floor(nominal x persen / 100);
 * sisa rupiah ditambahkan ke pengguna dengan ID terkecil.
 */
class SavingsCalculator
{
    public const WEEK_THRESHOLD = 8;

    /** @var array<int, int> */
    public const MILESTONES = [25, 50, 75, 100];

    /**
     * @param  array<int|string, int>  $shares  [userId => percent]
     */
    public function sharesAreValid(array $shares): bool
    {
        if ($shares === []) {
            return false;
        }

        $sum = 0;
        foreach ($shares as $percent) {
            if (! is_int($percent) || $percent < 0 || $percent > 100) {
                return false;
            }
            $sum += $percent;
        }

        return $sum === 100;
    }

    /**
     * Bagi satu nominal menurut persentase penanggung.
     *
     * @param  array<int|string, int>  $shares  [userId => percent], jumlah harus 100
     * @return array<int, int> [userId => rupiah]
     */
    public function splitAmount(?int $amount, array $shares): array
    {
        if (! $this->sharesAreValid($shares)) {
            throw new InvalidArgumentException('Jumlah persentase harus 100.');
        }

        $normalized = [];
        foreach ($shares as $userId => $percent) {
            $normalized[(int) $userId] = (int) $percent;
        }
        ksort($normalized);

        $amount = max(0, (int) ($amount ?? 0));
        $portions = [];
        $assigned = 0;

        foreach ($normalized as $userId => $percent) {
            $portion = intdiv($amount * $percent, 100);
            $portions[$userId] = $portion;
            $assigned += $portion;
        }

        $remainder = $amount - $assigned;
        if ($remainder > 0) {
            foreach ($normalized as $userId => $percent) {
                if ($percent > 0) {
                    $portions[$userId] += $remainder;
                    break;
                }
            }
        }

        return $portions;
    }

    /**
     * @param  array{id?: int, name?: string, estimated?: ?int, actual?: ?int, shares?: array<int|string, int>}  $item
     * @return array{
     *     id: ?int, name: string, estimated: ?int, actual: ?int, variance: ?int,
     *     has_estimate: bool, shares: array<int, int>, portions: array<int, int>
     * }
     */
    public function itemBreakdown(array $item): array
    {
        $estimated = isset($item['estimated']) ? (int) $item['estimated'] : null;
        $actual = isset($item['actual']) ? (int) $item['actual'] : null;
        $shares = [];
        foreach (($item['shares'] ?? []) as $userId => $percent) {
            $shares[(int) $userId] = (int) $percent;
        }
        ksort($shares);

        $hasEstimate = $estimated !== null && $estimated > 0;
        $portions = [];

        if ($shares !== [] && $this->sharesAreValid($shares)) {
            $portions = $this->splitAmount($hasEstimate ? $estimated : 0, $shares);
        } else {
            foreach (array_keys($shares) as $userId) {
                $portions[$userId] = 0;
            }
        }

        return [
            'id' => isset($item['id']) ? (int) $item['id'] : null,
            'name' => (string) ($item['name'] ?? ''),
            'estimated' => $estimated,
            'actual' => $actual,
            'variance' => ($estimated !== null && $actual !== null) ? $actual - $estimated : null,
            'has_estimate' => $hasEstimate,
            'shares' => $shares,
            'portions' => $portions,
        ];
    }

    /**
     * Kewajiban tiap orang dari seluruh keperluan berbudget.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $userIds
     * @return array<int, int> [userId => rupiah]
     */
    public function obligations(array $items, array $userIds): array
    {
        $totals = $this->zeroMap($userIds);

        foreach ($items as $item) {
            $breakdown = $this->itemBreakdown($item);
            foreach ($breakdown['portions'] as $userId => $portion) {
                $totals[$userId] = ($totals[$userId] ?? 0) + $portion;
            }
        }

        ksort($totals);

        return $totals;
    }

    /**
     * Target nominal.
     *  1. Ada keperluan berbudget: jumlah perkiraan semua keperluan.
     *  2. Tidak ada, tetapi nominal manual terisi: nominal manual dibagi 50:50.
     *  3. Keduanya kosong: null.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $userIds
     * @return array{amount: ?int, source: ?string, manual_ignored: bool, obligations: array<int, int>}
     */
    public function target(array $items, ?int $manualTarget, array $userIds): array
    {
        $sortedIds = $this->sortedIds($userIds);
        $budgetedTotal = 0;
        $hasBudgeted = false;

        foreach ($items as $item) {
            $estimated = isset($item['estimated']) ? (int) $item['estimated'] : 0;
            if ($estimated > 0) {
                $hasBudgeted = true;
                $budgetedTotal += $estimated;
            }
        }

        if ($hasBudgeted) {
            return [
                'amount' => $budgetedTotal,
                'source' => 'items',
                'manual_ignored' => $manualTarget !== null && $manualTarget > 0,
                'obligations' => $this->obligations($items, $sortedIds),
            ];
        }

        if ($manualTarget !== null && $manualTarget > 0) {
            $even = $this->evenShares($sortedIds);

            return [
                'amount' => $manualTarget,
                'source' => 'manual',
                'manual_ignored' => false,
                'obligations' => $even === []
                    ? $this->zeroMap($sortedIds)
                    : $this->splitAmount($manualTarget, $even),
            ];
        }

        return [
            'amount' => null,
            'source' => null,
            'manual_ignored' => false,
            'obligations' => $this->zeroMap($sortedIds),
        ];
    }

    /**
     * @param  array<int, array{user_id: int, amount: int}>  $contributions
     * @param  array<int, int>  $userIds
     * @return array{total: int, per_user: array<int, int>}
     */
    public function collected(array $contributions, array $userIds): array
    {
        $perUser = $this->zeroMap($userIds);
        $total = 0;

        foreach ($contributions as $contribution) {
            $amount = max(0, (int) ($contribution['amount'] ?? 0));
            $userId = (int) ($contribution['user_id'] ?? 0);
            $perUser[$userId] = ($perUser[$userId] ?? 0) + $amount;
            $total += $amount;
        }

        ksort($perUser);

        return ['total' => $total, 'per_user' => $perUser];
    }

    /**
     * @return array{remaining: int, excess: int}
     */
    public function remaining(?int $target, int $collected): array
    {
        if ($target === null) {
            return ['remaining' => 0, 'excess' => 0];
        }

        return [
            'remaining' => max(0, $target - $collected),
            'excess' => max(0, $collected - $target),
        ];
    }

    /**
     * Progres murni tanpa batas 100 (dibulatkan ke bawah). null bila target kosong atau 0.
     */
    public function rawProgressPercent(?int $target, int $collected): ?int
    {
        if ($target === null || $target <= 0) {
            return null;
        }

        return (int) intdiv(max(0, $collected) * 100, $target);
    }

    /**
     * Progres tampilan 0-100 (dibulatkan ke bawah, dibatasi 100). null bila target kosong atau 0.
     */
    public function progressPercent(?int $target, int $collected): ?int
    {
        $raw = $this->rawProgressPercent($target, $collected);

        return $raw === null ? null : (int) min(100, $raw);
    }

    public function isAchieved(?int $target, int $collected): bool
    {
        return $target !== null && $target > 0 && $collected >= $target;
    }

    /**
     * Milestone tertinggi (25, 50, 75, 100) yang baru dilewati saat persen naik.
     * Mengembalikan null bila tidak ada target, persen turun/tetap, atau tidak melewati ambang baru.
     */
    public function highestCrossedMilestone(?int $beforePercent, ?int $afterPercent): ?int
    {
        if ($beforePercent === null || $afterPercent === null || $afterPercent <= $beforePercent) {
            return null;
        }

        $crossed = null;
        foreach (self::MILESTONES as $threshold) {
            if ($beforePercent < $threshold && $afterPercent >= $threshold) {
                $crossed = $threshold;
            }
        }

        return $crossed;
    }

    /**
     * Perlu setor per minggu (sisa waktu <= 8 minggu) atau per bulan.
     *
     * @return array{state: string, amount: ?int, unit: ?string, periods: ?int, remaining: int}
     */
    public function needToSave(int $remaining, DateTimeInterface|string|null $deadline, DateTimeInterface|string|null $today = null): array
    {
        $base = ['state' => 'ok', 'amount' => null, 'unit' => null, 'periods' => null, 'remaining' => max(0, $remaining)];

        if ($remaining <= 0) {
            return ['state' => 'done'] + $base;
        }

        $deadlineDate = $this->toDate($deadline);
        if ($deadlineDate === null) {
            return ['state' => 'no_deadline'] + $base;
        }

        $todayDate = $this->toDate($today) ?? CarbonImmutable::today('Asia/Jakarta');
        $days = (int) round($todayDate->diffInDays($deadlineDate, false));

        if ($days < 0) {
            return ['state' => 'overdue'] + $base;
        }

        $weeks = max(1, (int) ceil($days / 7));
        $months = max(1, (int) ceil($days / 30));
        $useWeeks = $weeks <= self::WEEK_THRESHOLD;
        $periods = $useWeeks ? $weeks : $months;

        return [
            'state' => 'ok',
            'amount' => intdiv($remaining + $periods - 1, $periods),
            'unit' => $useWeeks ? 'week' : 'month',
            'periods' => $periods,
            'remaining' => $remaining,
        ];
    }

    /**
     * Sisa hari ke deadline (negatif bila lewat), null bila tanpa deadline.
     */
    public function daysUntil(DateTimeInterface|string|null $deadline, DateTimeInterface|string|null $today = null): ?int
    {
        $deadlineDate = $this->toDate($deadline);
        if ($deadlineDate === null) {
            return null;
        }

        $todayDate = $this->toDate($today) ?? CarbonImmutable::today('Asia/Jakarta');

        return (int) round($todayDate->diffInDays($deadlineDate, false));
    }

    /**
     * Peringatan non-blokir untuk tanggal target.
     *
     * @return array<int, string> kunci: deadline_after_activity, activity_past
     */
    public function goalWarnings(
        DateTimeInterface|string|null $activityDate,
        DateTimeInterface|string|null $deadline,
        DateTimeInterface|string|null $today = null,
    ): array {
        $activity = $this->toDate($activityDate);
        $deadlineDate = $this->toDate($deadline);
        $todayDate = $this->toDate($today) ?? CarbonImmutable::today('Asia/Jakarta');
        $warnings = [];

        if ($activity !== null && $deadlineDate !== null && $deadlineDate->greaterThan($activity)) {
            $warnings[] = 'deadline_after_activity';
        }

        if ($activity !== null && $activity->lessThan($todayDate)) {
            $warnings[] = 'activity_past';
        }

        return $warnings;
    }

    /**
     * Label sisa waktu ringkas untuk kartu daftar Celengan & Beranda.
     */
    public function timeRemainingLabel(
        ?int $target,
        int $collected,
        DateTimeInterface|string|null $deadline,
        DateTimeInterface|string|null $today = null,
    ): string {
        if ($target !== null && $target > 0 && $collected >= $target) {
            return 'Target tercapai';
        }

        $deadlineDate = $this->toDate($deadline);
        if ($deadlineDate === null) {
            return 'Deadline belum diatur.';
        }

        $days = $this->daysUntil($deadlineDate, $today);
        if ($days === null) {
            return 'Deadline belum diatur.';
        }

        if ($days < 0) {
            return 'Lewat deadline';
        }

        if ($days === 0) {
            return 'Deadline hari ini';
        }

        if ($days < 7) {
            return 'Sisa ' . $days . ' hari';
        }

        $weeks = max(1, (int) ceil($days / 7));
        if ($weeks <= self::WEEK_THRESHOLD) {
            return 'Sisa ' . $weeks . ' minggu';
        }

        $months = max(1, (int) ceil($days / 30));

        return 'Sisa ' . $months . ' bulan';
    }

    /**
     * Paket data murni untuk keempat diagram SVG (viewBox lebar 320).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $userIds
     * @param  array<int, array{id?: int, user_id: int, amount: int, date?: DateTimeInterface|string|null}>  $contributions
     * @param  array<int, string>  $names  [userId => nama tampilan]
     * @return array{
     *     total: array<string, mixed>,
     *     people: array<string, mixed>,
     *     items: array<string, mixed>,
     *     cumulative: array<string, mixed>
     * }
     */
    public function charts(
        array $items,
        ?int $manualTarget,
        array $userIds,
        array $contributions = [],
        ?int $viewerId = null,
        array $names = [],
        DateTimeInterface|string|null $deadline = null,
        DateTimeInterface|string|null $today = null,
    ): array {
        $summary = $this->summarize($items, $manualTarget, $userIds, $contributions, $deadline, $today);
        $sortedIds = $this->sortedIds($userIds);
        $meId = ($viewerId !== null && in_array($viewerId, $sortedIds, true))
            ? $viewerId
            : ($sortedIds[0] ?? 0);
        $partnerId = null;
        foreach ($sortedIds as $uid) {
            if ($uid !== $meId) {
                $partnerId = $uid;
                break;
            }
        }

        return [
            'total' => $this->chartTotal($summary, $meId, $partnerId, $names),
            'people' => $this->chartPeople($summary, $meId, $partnerId, $names),
            'items' => $this->chartItems($summary, $meId, $partnerId, $names),
            'cumulative' => $this->chartCumulative(
                $contributions,
                $summary['target'],
                $meId,
                $partnerId,
                $names,
                $deadline,
                $today
            ),
        ];
    }

    /**
     * (a) Data diagram SVG progres total bertumpuk (viewBox 320 x 32).
     *
     * @param  array<string, mixed>  $summary
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    public function chartTotal(array $summary, int $meId, ?int $partnerId, array $names = []): array
    {
        $trackX = 2;
        $trackW = 316;
        $target = $summary['target'];
        $collected = (int) ($summary['collected'] ?? 0);
        $remaining = $summary['remaining'] !== null ? (int) $summary['remaining'] : null;
        $excess = (int) ($summary['excess'] ?? 0);
        $progressPct = $summary['progress_percent'];

        $meAmount = (int) ($summary['collected_by'][$meId] ?? 0);
        $partnerAmount = $partnerId !== null ? (int) ($summary['collected_by'][$partnerId] ?? 0) : 0;
        $meName = $names[$meId] ?? 'Kamu';
        $partnerName = $partnerId !== null ? ($names[$partnerId] ?? 'Pasangan') : null;

        $meW = 0;
        $partnerW = 0;
        if ($target !== null && $target > 0 && $progressPct !== null) {
            $filledW = (int) intdiv($progressPct * $trackW, 100);
            $meW = min($filledW, (int) intdiv($meAmount * $trackW, $target));
            if ($partnerAmount > 0) {
                $partnerW = max(0, $filledW - $meW);
            } elseif ($meAmount > 0) {
                $meW = $filledW;
            }
        }
        $remainW = max(0, $trackW - $meW - $partnerW);

        if ($target === null || $target <= 0) {
            $aria = sprintf(
                'Diagram progres total: target nominal belum diatur, terkumpul %s (Kamu %s%s).',
                Money::format($collected),
                Money::format($meAmount),
                $partnerName !== null ? ', ' . $partnerName . ' ' . Money::format($partnerAmount) : ''
            );
        } else {
            $tail = $excess > 0
                ? 'lebih ' . Money::format($excess)
                : 'sisa ' . Money::format((int) $remaining);
            $aria = sprintf(
                'Diagram progres total %d persen: terkumpul %s dari target %s (Kamu %s%s, %s).',
                (int) $progressPct,
                Money::format($collected),
                Money::format($target),
                Money::format($meAmount),
                $partnerName !== null ? ', ' . $partnerName . ' ' . Money::format($partnerAmount) : '',
                $tail
            );
        }

        return [
            'view_box' => '0 0 320 32',
            'has_target' => $target !== null && $target > 0,
            'target' => $target,
            'collected' => $collected,
            'remaining' => $remaining,
            'excess' => $excess,
            'progress_percent' => $progressPct,
            'achieved' => (bool) ($summary['achieved'] ?? false),
            'track_x' => $trackX,
            'track_width' => $trackW,
            'segments' => [
                'me' => [
                    'x' => $trackX,
                    'width' => $meW,
                    'amount' => $meAmount,
                    'label' => 'Kamu (' . $meName . ')',
                ],
                'partner' => [
                    'x' => $trackX + $meW,
                    'width' => $partnerW,
                    'amount' => $partnerAmount,
                    'label' => $partnerName,
                ],
                'remain' => [
                    'x' => $trackX + $meW + $partnerW,
                    'width' => $remainW,
                    'amount' => $remaining ?? 0,
                    'label' => 'Belum terkumpul',
                ],
            ],
            'aria_label' => $aria,
        ];
    }

    /**
     * (b) Data diagram SVG setoran per orang terhadap kewajiban dengan garis penanda 100%.
     *
     * @param  array<string, mixed>  $summary
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    public function chartPeople(array $summary, int $meId, ?int $partnerId, array $names = []): array
    {
        $trackX = 2;
        $trackW = 316;
        $orderedIds = $partnerId !== null ? [$meId, $partnerId] : [$meId];

        $maxRawPct = 100;
        foreach ($orderedIds as $uid) {
            $raw = $summary['per_person'][$uid]['raw_progress_percent'] ?? null;
            if ($raw !== null && $raw > $maxRawPct) {
                $maxRawPct = (int) $raw;
            }
        }
        $scaleMaxPct = $maxRawPct > 100 ? min(150, max(120, $maxRawPct)) : 100;
        $markerX = $scaleMaxPct === 100
            ? ($trackX + $trackW - 2)
            : ($trackX + (int) intdiv(100 * $trackW, $scaleMaxPct));

        $rows = [];
        $ariaParts = [];
        $rowHeight = 52;

        foreach ($orderedIds as $index => $uid) {
            $isMe = $uid === $meId;
            $rawName = $names[$uid] ?? ($isMe ? 'Kamu' : 'Pasangan');
            $displayLabel = $isMe ? ('Kamu (' . $rawName . ')') : $rawName;
            $person = $summary['per_person'][$uid] ?? [
                'obligation' => 0,
                'contributed' => 0,
                'remaining' => 0,
                'excess' => 0,
                'progress_percent' => null,
                'raw_progress_percent' => null,
            ];

            $obligation = (int) $person['obligation'];
            $contributed = (int) $person['contributed'];
            $rawPct = $person['raw_progress_percent'];

            if ($obligation > 0 && $rawPct !== null) {
                $clampedRatio = min($scaleMaxPct, max(0, (int) $rawPct));
                $fillW = (int) intdiv($clampedRatio * $trackW, $scaleMaxPct);
                if ($contributed > 0 && $fillW === 0) {
                    $fillW = 2;
                }
            } elseif ($contributed > 0) {
                $fillW = $markerX - $trackX;
            } else {
                $fillW = 0;
            }

            $yOffset = $index * $rowHeight;
            $rows[] = [
                'user_id' => $uid,
                'role' => $isMe ? 'me' : 'partner',
                'label' => $displayLabel,
                'short_label' => $this->truncateLabel($displayLabel, 17),
                'compact_pair' => Money::compact($contributed) . ' / ' . Money::compact($obligation),
                'contributed' => $contributed,
                'obligation' => $obligation,
                'remaining' => (int) $person['remaining'],
                'excess' => (int) $person['excess'],
                'progress_percent' => $person['progress_percent'],
                'raw_progress_percent' => $rawPct,
                'y' => $yOffset,
                'fill_width' => min($trackW, max(0, $fillW)),
            ];

            $ariaParts[] = sprintf(
                '%s setor %s dari kewajiban %s',
                $displayLabel,
                Money::format($contributed),
                Money::format($obligation)
            );
        }

        $svgHeight = count($rows) * $rowHeight + 6;

        return [
            'view_box' => '0 0 320 ' . $svgHeight,
            'height' => $svgHeight,
            'track_x' => $trackX,
            'track_width' => $trackW,
            'marker_x' => $markerX,
            'scale_max_percent' => $scaleMaxPct,
            'rows' => $rows,
            'aria_label' => 'Diagram setoran per orang: ' . implode('; ', $ariaParts) . '.',
        ];
    }

    /**
     * (c) Data diagram SVG rincian keperluan proporsional dengan pembagian dua warna penanggung.
     *
     * @param  array<string, mixed>  $summary
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    public function chartItems(array $summary, int $meId, ?int $partnerId, array $names = []): array
    {
        $barX = 2;
        $maxBarW = 212;
        $allItems = $summary['items'] ?? [];
        $budgeted = array_values(array_filter(
            $allItems,
            static fn (array $item): bool => ! empty($item['has_estimate']) && (int) ($item['estimated'] ?? 0) > 0
        ));

        $maxEstimate = 0;
        foreach ($budgeted as $item) {
            $maxEstimate = max($maxEstimate, (int) $item['estimated']);
        }

        $rowHeight = 42;
        $bars = [];
        foreach ($budgeted as $index => $item) {
            $est = (int) $item['estimated'];
            $mePortion = (int) ($item['portions'][$meId] ?? 0);
            $partnerPortion = $partnerId !== null ? (int) ($item['portions'][$partnerId] ?? 0) : 0;

            $totalW = $maxEstimate > 0 ? max(6, (int) intdiv($est * $maxBarW, $maxEstimate)) : 0;
            $meW = $est > 0 ? min($totalW, (int) intdiv($mePortion * $totalW, $est)) : 0;
            if ($partnerPortion > 0) {
                $partnerW = max(0, $totalW - $meW);
            } else {
                $meW = $totalW;
                $partnerW = 0;
            }

            $bars[] = [
                'id' => $item['id'] ?? null,
                'name' => (string) $item['name'],
                'short_name' => $this->truncateLabel((string) $item['name'], 28),
                'estimated' => $est,
                'amount_label' => strlen(Money::format($est)) <= 12 ? Money::format($est) : Money::compact($est),
                'me_portion' => $mePortion,
                'partner_portion' => $partnerPortion,
                'bar_x' => $barX,
                'total_width' => $totalW,
                'me_width' => $meW,
                'partner_width' => $partnerW,
                'y' => $index * $rowHeight,
            ];
        }

        $unbudgetedCount = (int) ($summary['items_total']['unbudgeted_count'] ?? 0);
        $svgHeight = max(44, count($bars) * $rowHeight + 6);
        $meLabel = 'Kamu (' . ($names[$meId] ?? 'Kamu') . ')';
        $partnerLabel = $partnerId !== null ? ($names[$partnerId] ?? 'Pasangan') : null;

        $aria = $bars === []
            ? 'Diagram rincian keperluan: belum ada keperluan dengan perkiraan biaya.'
            : sprintf(
                'Diagram rincian %d keperluan berbudget dengan total perkiraan %s.',
                count($bars),
                Money::format((int) ($summary['items_total']['estimated'] ?? 0))
            );

        return [
            'view_box' => '0 0 320 ' . $svgHeight,
            'height' => $svgHeight,
            'has_bars' => $bars !== [],
            'max_bar_width' => $maxBarW,
            'max_estimate' => $maxEstimate,
            'unbudgeted_count' => $unbudgetedCount,
            'me_label' => $meLabel,
            'partner_label' => $partnerLabel,
            'bars' => $bars,
            'aria_label' => $aria,
        ];
    }

    /**
     * (d) Data diagram SVG kumulatif setoran dari waktu ke waktu (garis tangga, titik, target, deadline).
     *
     * @param  array<int, array{id?: int, user_id: int, amount: int, date?: DateTimeInterface|string|null, contributed_on?: DateTimeInterface|string|null}>  $contributions
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    public function chartCumulative(
        array $contributions,
        ?int $target,
        int $meId,
        ?int $partnerId = null,
        array $names = [],
        DateTimeInterface|string|null $deadline = null,
        DateTimeInterface|string|null $today = null,
    ): array {
        $plotLeft = 56;
        $plotRight = 310;
        $plotW = $plotRight - $plotLeft; // 254
        $plotTop = 18;
        $plotBottom = 130;
        $plotH = $plotBottom - $plotTop; // 112

        $todayDate = $this->toDate($today) ?? CarbonImmutable::today('Asia/Jakarta');
        $deadlineDate = $this->toDate($deadline);

        $normalized = [];
        foreach ($contributions as $idx => $row) {
            $amount = max(0, (int) ($row['amount'] ?? 0));
            if ($amount <= 0) {
                continue;
            }
            $rawDate = $row['date'] ?? ($row['contributed_on'] ?? null);
            $dateObj = $this->toDate($rawDate) ?? $todayDate;

            $normalized[] = [
                'seq' => $idx,
                'id' => isset($row['id']) ? (int) $row['id'] : $idx,
                'user_id' => (int) ($row['user_id'] ?? 0),
                'amount' => $amount,
                'date' => $dateObj,
                'date_str' => $dateObj->format('Y-m-d'),
            ];
        }

        usort($normalized, static function (array $a, array $b): int {
            $cmp = strcmp($a['date_str'], $b['date_str']);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['id'] <=> $b['id'];
        });

        $candidateDates = array_map(static fn (array $r): CarbonImmutable => $r['date'], $normalized);
        if ($deadlineDate !== null) {
            $candidateDates[] = $deadlineDate;
        }
        if ($candidateDates === []) {
            $candidateDates[] = $todayDate;
        }

        $minDate = $candidateDates[0];
        $maxDate = $candidateDates[0];
        foreach ($candidateDates as $d) {
            if ($d->lessThan($minDate)) {
                $minDate = $d;
            }
            if ($d->greaterThan($maxDate)) {
                $maxDate = $d;
            }
        }

        $rawSpan = (int) round($minDate->diffInDays($maxDate, false));
        if ($rawSpan === 0) {
            $minDate = $minDate->subDay();
            $maxDate = $maxDate->addDay();
        } elseif ($rawSpan === 1) {
            $maxDate = $maxDate->addDay();
        }

        $spanDays = max(2, (int) round($minDate->diffInDays($maxDate, false)));
        $midDate = $minDate->addDays(intdiv($spanDays, 2));

        $running = 0;
        foreach ($normalized as &$entry) {
            $running += $entry['amount'];
            $entry['cumulative'] = $running;
        }
        unset($entry);

        $maxYVal = max(1, (int) ($target ?? 0), $running);

        $xForDate = static function (CarbonImmutable $date) use ($minDate, $spanDays, $plotLeft, $plotW): int {
            $offset = max(0, min($spanDays, (int) round($minDate->diffInDays($date, false))));

            return $plotLeft + (int) intdiv($offset * $plotW, $spanDays);
        };

        $yForAmount = static function (int $amount) use ($maxYVal, $plotBottom, $plotH): int {
            $clamped = max(0, min($maxYVal, $amount));

            return $plotBottom - (int) intdiv($clamped * $plotH, $maxYVal);
        };

        $points = [];
        $pathCommands = [];
        $prevY = $yForAmount(0);

        if ($normalized !== []) {
            $firstX = $xForDate($normalized[0]['date']);
            $startX = min($plotLeft, $firstX);
            $pathCommands[] = 'M ' . $startX . ' ' . $prevY;

            foreach ($normalized as $entry) {
                $px = $xForDate($entry['date']);
                $py = $yForAmount($entry['cumulative']);
                $isMe = $entry['user_id'] === $meId;
                $whoName = $isMe
                    ? ('Kamu (' . ($names[$meId] ?? 'Kamu') . ')')
                    : ($names[$entry['user_id']] ?? 'Pasangan');

                $pathCommands[] = 'H ' . $px;
                $pathCommands[] = 'V ' . $py;
                $prevY = $py;

                $points[] = [
                    'x' => $px,
                    'y' => $py,
                    'role' => $isMe ? 'me' : 'partner',
                    'user_label' => $whoName,
                    'date' => $entry['date_str'],
                    'date_short' => $this->shortDateLabel($entry['date']),
                    'amount' => $entry['amount'],
                    'cumulative' => $entry['cumulative'],
                ];
            }

            $lastPointX = $points[count($points) - 1]['x'];
            $extendToDate = $todayDate->greaterThan($maxDate) ? $maxDate : $todayDate;
            $extendX = max($lastPointX, $xForDate($extendToDate));
            if ($extendX > $lastPointX) {
                $pathCommands[] = 'H ' . $extendX;
            }
        }

        $targetY = ($target !== null && $target > 0) ? $yForAmount($target) : null;
        $deadlineX = $deadlineDate !== null ? $xForDate($deadlineDate) : null;
        $isOverdue = $deadlineDate !== null
            && $deadlineDate->lessThan($todayDate)
            && ($target === null || $target <= 0 || $running < $target);

        $midYAmount = intdiv($maxYVal, 2);

        $aria = $points === []
            ? 'Grafik kumulatif setoran: belum ada setoran tercatat.'
            : sprintf(
                'Grafik kumulatif %d setoran dari %s sampai %s dengan total %s%s.',
                count($points),
                $this->shortDateLabel($normalized[0]['date']),
                $this->shortDateLabel($normalized[count($normalized) - 1]['date']),
                Money::format($running),
                ($target !== null && $target > 0) ? ' dari target ' . Money::format($target) : ''
            );

        return [
            'view_box' => '0 0 320 166',
            'has_data' => $points !== [],
            'plot' => [
                'left' => $plotLeft,
                'right' => $plotRight,
                'top' => $plotTop,
                'bottom' => $plotBottom,
                'width' => $plotW,
                'height' => $plotH,
            ],
            'y_ticks' => [
                ['y' => $plotBottom, 'label' => 'Rp0'],
                ['y' => $yForAmount($midYAmount), 'label' => Money::compact($midYAmount)],
                ['y' => $plotTop, 'label' => Money::compact($maxYVal)],
            ],
            'axis_dates' => [
                'start' => ['x' => $plotLeft, 'iso' => $minDate->format('Y-m-d'), 'label' => $this->shortDateLabel($minDate)],
                'mid' => ['x' => $plotLeft + intdiv($plotW, 2), 'iso' => $midDate->format('Y-m-d'), 'label' => $this->shortDateLabel($midDate)],
                'end' => ['x' => $plotRight, 'iso' => $maxDate->format('Y-m-d'), 'label' => $this->shortDateLabel($maxDate)],
            ],
            'target_line' => $targetY !== null ? [
                'y' => $targetY,
                'amount' => $target,
                'label' => 'Target ' . Money::compact($target),
            ] : null,
            'deadline_line' => $deadlineX !== null ? [
                'x' => $deadlineX,
                'iso' => $deadlineDate->format('Y-m-d'),
                'label' => 'DL ' . $this->shortDateLabel($deadlineDate),
                'is_overdue' => $isOverdue,
            ] : null,
            'step_path' => implode(' ', $pathCommands),
            'points' => $points,
            'total_collected' => $running,
            'max_y' => $maxYVal,
            'me_label' => 'Kamu (' . ($names[$meId] ?? 'Kamu') . ')',
            'partner_label' => $partnerId !== null ? ($names[$partnerId] ?? 'Pasangan') : null,
            'aria_label' => $aria,
        ];
    }

    private function truncateLabel(string $text, int $maxChars): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (mb_strlen($clean, 'UTF-8') <= $maxChars) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, max(1, $maxChars - 1), 'UTF-8')) . '…';
    }

    private function shortDateLabel(CarbonImmutable $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $date->day . ' ' . ($months[$date->month] ?? $date->format('M'));
    }

    /**
     * Ringkasan lengkap untuk Blade.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $userIds
     * @param  array<int, array{user_id: int, amount: int}>  $contributions
     * @return array<string, mixed>
     */
    public function summarize(
        array $items,
        ?int $manualTarget,
        array $userIds,
        array $contributions = [],
        DateTimeInterface|string|null $deadline = null,
        DateTimeInterface|string|null $today = null,
    ): array {
        $sortedIds = $this->sortedIds($userIds);
        $target = $this->target($items, $manualTarget, $sortedIds);
        $collected = $this->collected($contributions, $sortedIds);
        $remaining = $this->remaining($target['amount'], $collected['total']);

        $breakdowns = array_map(fn (array $item): array => $this->itemBreakdown($item), $items);

        $estimatedTotal = 0;
        $actualTotal = 0;
        $hasActual = false;
        $unbudgeted = 0;

        foreach ($breakdowns as $breakdown) {
            if ($breakdown['has_estimate']) {
                $estimatedTotal += (int) $breakdown['estimated'];
            } else {
                $unbudgeted++;
            }

            if ($breakdown['actual'] !== null) {
                $hasActual = true;
                $actualTotal += $breakdown['actual'];
            }
        }

        $perPerson = [];
        foreach ($sortedIds as $userId) {
            $obligation = (int) ($target['obligations'][$userId] ?? 0);
            $contributed = (int) ($collected['per_user'][$userId] ?? 0);
            $personRemaining = $this->remaining($obligation, $contributed);
            $personProgress = $obligation > 0 ? $this->progressPercent($obligation, $contributed) : null;

            $perPerson[$userId] = [
                'obligation' => $obligation,
                'contributed' => $contributed,
                'remaining' => $personRemaining['remaining'],
                'excess' => $personRemaining['excess'],
                'progress_percent' => $personProgress,
                'raw_progress_percent' => $obligation > 0 ? $this->rawProgressPercent($obligation, $contributed) : null,
                'bar_percent' => $personProgress !== null ? $personProgress : ($contributed > 0 ? 100 : 0),
                'need_to_save' => $this->needToSave($personRemaining['remaining'], $deadline, $today),
            ];
        }

        $progressPercent = $this->progressPercent($target['amount'], $collected['total']);
        $barSegments = [];
        if ($target['amount'] !== null && $target['amount'] > 0 && $progressPercent !== null) {
            $budgetLeft = $progressPercent;
            $lastActiveUid = null;
            foreach ($sortedIds as $uid) {
                $userCollected = max(0, (int) ($collected['per_user'][$uid] ?? 0));
                if ($userCollected > 0) {
                    $lastActiveUid = $uid;
                }
                $pct = min($budgetLeft, (int) intdiv($userCollected * 100, $target['amount']));
                $barSegments[$uid] = $pct;
                $budgetLeft -= $pct;
            }
            if ($budgetLeft > 0 && $lastActiveUid !== null) {
                $barSegments[$lastActiveUid] += $budgetLeft;
            }
        } else {
            foreach ($sortedIds as $uid) {
                $barSegments[$uid] = 0;
            }
        }

        $remainSegment = max(0, 100 - array_sum($barSegments));
        $actualTotalVal = $hasActual ? $actualTotal : null;
        $totalVariance = ($hasActual && $estimatedTotal > 0) ? ($actualTotal - $estimatedTotal) : null;

        return [
            'target' => $target['amount'],
            'target_source' => $target['source'],
            'manual_ignored' => $target['manual_ignored'],
            'collected' => $collected['total'],
            'collected_by' => $collected['per_user'],
            'bar_segments' => $barSegments,
            'remain_segment' => $remainSegment,
            'remaining' => $target['amount'] === null ? null : $remaining['remaining'],
            'excess' => $remaining['excess'],
            'progress_percent' => $progressPercent,
            'raw_progress_percent' => $this->rawProgressPercent($target['amount'], $collected['total']),
            'achieved' => $this->isAchieved($target['amount'], $collected['total']),
            'per_person' => $perPerson,
            'need_to_save' => $target['amount'] === null
                ? ['state' => 'no_target', 'amount' => null, 'unit' => null, 'periods' => null, 'remaining' => 0]
                : $this->needToSave($remaining['remaining'], $deadline, $today),
            'days_left' => $this->daysUntil($deadline, $today),
            'items' => $breakdowns,
            'items_total' => [
                'estimated' => $estimatedTotal,
                'actual' => $actualTotalVal,
                'variance' => $totalVariance,
                'portions' => $target['source'] === 'items' ? $target['obligations'] : $this->zeroMap($sortedIds),
                'unbudgeted_count' => $unbudgeted,
            ],
        ];
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, int>
     */
    private function sortedIds(array $userIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $userIds)));
        sort($ids);

        return $ids;
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, int>
     */
    private function zeroMap(array $userIds): array
    {
        $map = [];
        foreach ($this->sortedIds($userIds) as $userId) {
            $map[$userId] = 0;
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $sortedIds
     * @return array<int, int>
     */
    private function evenShares(array $sortedIds): array
    {
        if ($sortedIds === []) {
            return [];
        }

        if (count($sortedIds) === 1) {
            return [$sortedIds[0] => 100];
        }

        return [$sortedIds[0] => 50, $sortedIds[1] => 50];
    }

    private function toDate(DateTimeInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $dateString = $value instanceof DateTimeInterface
            ? $value->format('Y-m-d')
            : substr(trim($value), 0, 10);

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $dateString, 'Asia/Jakarta');

        return $date === false ? null : $date;
    }
}
