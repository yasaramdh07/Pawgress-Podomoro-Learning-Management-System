<?php

namespace App\Services\Savings;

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
