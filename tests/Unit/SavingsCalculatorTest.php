<?php

namespace Tests\Unit;

use App\Services\Savings\SavingsCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SavingsCalculatorTest extends TestCase
{
    private SavingsCalculator $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calc = new SavingsCalculator();
    }

    public function test_single_bearer_assigns_full_amount_to_selected_user(): void
    {
        $this->assertSame([1 => 350_000], $this->calc->splitAmount(350_000, [1 => 100]));
        $this->assertSame([2 => 350_000], $this->calc->splitAmount(350_000, [2 => 100]));
        $this->assertSame([1 => 0, 2 => 350_000], $this->calc->splitAmount(350_000, [1 => 0, 2 => 100]));
    }

    public function test_fifty_fifty_with_odd_amount_adds_remainder_to_smallest_user_id(): void
    {
        $portions = $this->calc->splitAmount(100_001, [25 => 50, 10 => 50]);

        $this->assertSame([10 => 50_001, 25 => 50_000], $portions);
        $this->assertSame(100_001, array_sum($portions));
    }

    public function test_sixty_forty_and_custom_splits_with_rounding_remainder(): void
    {
        $portions6040 = $this->calc->splitAmount(100_003, [1 => 60, 2 => 40]);
        $this->assertSame([1 => 60_002, 2 => 40_001], $portions6040);
        $this->assertSame(100_003, array_sum($portions6040));

        $portions4060 = $this->calc->splitAmount(100_003, [1 => 40, 2 => 60]);
        $this->assertSame([1 => 40_002, 2 => 60_001], $portions4060);
        $this->assertSame(100_003, array_sum($portions4060));

        $portions3367 = $this->calc->splitAmount(101, [1 => 33, 2 => 67]);
        $this->assertSame([1 => 34, 2 => 67], $portions3367);
    }

    public function test_invalid_share_percentages_are_rejected(): void
    {
        $this->assertFalse($this->calc->sharesAreValid([]));
        $this->assertFalse($this->calc->sharesAreValid([1 => 50, 2 => 40]));
        $this->assertFalse($this->calc->sharesAreValid([1 => 110]));
        $this->assertFalse($this->calc->sharesAreValid([1 => -10, 2 => 110]));

        $this->expectException(InvalidArgumentException::class);
        $this->calc->splitAmount(100_000, [1 => 70, 2 => 20]);
    }

    public function test_three_mixed_items_plus_unbudgeted_item_compute_exact_obligations(): void
    {
        $items = [
            ['id' => 1, 'name' => 'Tiket kereta Wangi', 'estimated' => 300_000, 'actual' => 295_000, 'shares' => [2 => 100]],
            ['id' => 2, 'name' => 'Penginapan', 'estimated' => 450_001, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
            ['id' => 3, 'name' => 'Makan bareng', 'estimated' => 150_003, 'actual' => 160_003, 'shares' => [1 => 60, 2 => 40]],
            ['id' => 4, 'name' => 'Oleh-oleh', 'estimated' => null, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
        ];

        $summary = $this->calc->summarize(
            items: $items,
            manualTarget: 2_000_000,
            userIds: [2, 1],
            contributions: [],
            deadline: '2027-01-22',
            today: '2026-12-25',
        );

        $this->assertSame(900_004, $summary['target']);
        $this->assertSame('items', $summary['target_source']);
        $this->assertTrue($summary['manual_ignored']);

        $this->assertSame(315_003, $summary['per_person'][1]['obligation']);
        $this->assertSame(585_001, $summary['per_person'][2]['obligation']);
        $this->assertSame(
            $summary['target'],
            $summary['per_person'][1]['obligation'] + $summary['per_person'][2]['obligation']
        );

        $this->assertSame(1, $summary['items_total']['unbudgeted_count']);
        $this->assertFalse($summary['items'][3]['has_estimate']);
        $this->assertSame([1 => 0, 2 => 0], $summary['items'][3]['portions']);
        $this->assertSame(-5_000, $summary['items'][0]['variance']);
        $this->assertNull($summary['items'][1]['variance']);
        $this->assertSame(10_000, $summary['items'][2]['variance']);

        $this->assertSame('ok', $summary['need_to_save']['state']);
        $this->assertSame('week', $summary['need_to_save']['unit']);
        $this->assertSame(4, $summary['need_to_save']['periods']);
        $this->assertSame(225_001, $summary['need_to_save']['amount']);
    }

    public function test_manual_target_used_and_split_fifty_fifty_when_no_budgeted_items_exist(): void
    {
        $items = [
            ['id' => 1, 'name' => 'Catat tempat dulu', 'estimated' => null, 'actual' => null, 'shares' => [1 => 100]],
        ];

        $summary = $this->calc->summarize(
            items: $items,
            manualTarget: 1_500_001,
            userIds: [1, 2],
            contributions: [],
            deadline: '2027-04-25',
            today: '2026-12-25',
        );

        $this->assertSame(1_500_001, $summary['target']);
        $this->assertSame('manual', $summary['target_source']);
        $this->assertFalse($summary['manual_ignored']);
        $this->assertSame(750_001, $summary['per_person'][1]['obligation']);
        $this->assertSame(750_000, $summary['per_person'][2]['obligation']);

        $this->assertSame('month', $summary['need_to_save']['unit']);
        $this->assertSame(5, $summary['need_to_save']['periods']);
        $this->assertSame(300_001, $summary['need_to_save']['amount']);
    }

    public function test_no_budgeted_items_and_no_manual_target_yields_null_target(): void
    {
        $summary = $this->calc->summarize(
            items: [],
            manualTarget: null,
            userIds: [1, 2],
        );

        $this->assertNull($summary['target']);
        $this->assertNull($summary['target_source']);
        $this->assertNull($summary['remaining']);
        $this->assertNull($summary['progress_percent']);
        $this->assertFalse($summary['achieved']);
        $this->assertSame(0, $summary['per_person'][1]['obligation']);
        $this->assertSame(0, $summary['per_person'][2]['obligation']);
        $this->assertSame('no_target', $summary['need_to_save']['state']);
    }

    public function test_progress_boundaries_0_99_100_and_150_percent_plus_per_person_excess(): void
    {
        $target = 1_000_000;

        // 0%
        $this->assertSame(0, $this->calc->progressPercent($target, 0));
        $this->assertSame(0, $this->calc->rawProgressPercent($target, 0));
        $this->assertFalse($this->calc->isAchieved($target, 0));

        // 99% (dibulatkan ke bawah: 999.999 / 1.000.000 = 99,9999% -> harus 99, belum 100!)
        $this->assertSame(99, $this->calc->progressPercent($target, 999_999));
        $this->assertSame(99, $this->calc->rawProgressPercent($target, 999_999));
        $this->assertFalse($this->calc->isAchieved($target, 999_999));

        // 100%
        $this->assertSame(100, $this->calc->progressPercent($target, 1_000_000));
        $this->assertSame(100, $this->calc->rawProgressPercent($target, 1_000_000));
        $this->assertTrue($this->calc->isAchieved($target, 1_000_000));

        // 150%: tampilan dibatasi 100, raw 150, kelebihan terpisah 500.000
        $this->assertSame(100, $this->calc->progressPercent($target, 1_500_000));
        $this->assertSame(150, $this->calc->rawProgressPercent($target, 1_500_000));
        $this->assertSame(['remaining' => 0, 'excess' => 500_000], $this->calc->remaining($target, 1_500_000));

        // Ringkasan lengkap dengan 1 orang kurang setor & 1 orang lebih setor (total 150%)
        $summary = $this->calc->summarize(
            items: [
                ['id' => 1, 'name' => 'Kamar', 'estimated' => 1_000_000, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
            ],
            manualTarget: null,
            userIds: [1, 2],
            contributions: [
                ['user_id' => 1, 'amount' => 300_000],
                ['user_id' => 2, 'amount' => 1_200_000],
            ],
            deadline: '2027-01-10',
            today: '2026-12-25',
        );

        $this->assertSame(1_500_000, $summary['collected']);
        $this->assertSame(0, $summary['remaining']);
        $this->assertSame(500_000, $summary['excess']);
        $this->assertSame(100, $summary['progress_percent']);
        $this->assertSame(150, $summary['raw_progress_percent']);
        $this->assertSame(100, array_sum($summary['bar_segments']));
        $this->assertSame(0, $summary['remain_segment']);

        // User 1 masih kurang 200.000 (60%), User 2 kelebihan 700.000 (tampilan 100%)
        $this->assertSame(200_000, $summary['per_person'][1]['remaining']);
        $this->assertSame(0, $summary['per_person'][1]['excess']);
        $this->assertSame(60, $summary['per_person'][1]['progress_percent']);

        $this->assertSame(0, $summary['per_person'][2]['remaining']);
        $this->assertSame(700_000, $summary['per_person'][2]['excess']);
        $this->assertSame(100, $summary['per_person'][2]['progress_percent']);
        $this->assertSame(240, $summary['per_person'][2]['raw_progress_percent']);
    }

    public function test_need_to_save_weekly_vs_monthly_exact_8_weeks_today_1_day_left_overdue_and_no_deadline(): void
    {
        $today = '2026-12-25';

        // 1. Hari tersisa = 1 -> ceil(1 / 7) = 1 minggu
        $oneDay = $this->calc->needToSave(450_000, '2026-12-26', $today);
        $this->assertSame('ok', $oneDay['state']);
        $this->assertSame('week', $oneDay['unit']);
        $this->assertSame(1, $oneDay['periods']);
        $this->assertSame(450_000, $oneDay['amount']);

        // 2. Deadline hari ini (0 hari tersisa) -> minimal 1 minggu, belum lewat deadline
        $dueToday = $this->calc->needToSave(450_000, '2026-12-25', $today);
        $this->assertSame('ok', $dueToday['state']);
        $this->assertSame('week', $dueToday['unit']);
        $this->assertSame(1, $dueToday['periods']);
        $this->assertSame(450_000, $dueToday['amount']);

        // 3. Tepat 8 minggu (56 hari: 2026-12-25 -> 2027-02-19) -> masih per minggu (periods = 8), dibulatkan ke atas
        $exact8Weeks = $this->calc->needToSave(1_000_001, '2027-02-19', $today);
        $this->assertSame('ok', $exact8Weeks['state']);
        $this->assertSame('week', $exact8Weeks['unit']);
        $this->assertSame(8, $exact8Weeks['periods']);
        $this->assertSame(125_001, $exact8Weeks['amount']); // ceil(1.000.001 / 8) = 125.001

        // 4. Lebih dari 8 minggu (57 hari: 2026-12-25 -> 2027-02-20) -> beralih ke per bulan (ceil(57 / 30) = 2 bulan)
        $over8Weeks = $this->calc->needToSave(1_000_001, '2027-02-20', $today);
        $this->assertSame('ok', $over8Weeks['state']);
        $this->assertSame('month', $over8Weeks['unit']);
        $this->assertSame(2, $over8Weeks['periods']);
        $this->assertSame(500_001, $over8Weeks['amount']);

        // 5. Deadline lewat dengan sisa > 0 -> status overdue ("lewat deadline")
        $overdue = $this->calc->needToSave(200_000, '2026-12-24', $today);
        $this->assertSame('overdue', $overdue['state']);
        $this->assertSame(200_000, $overdue['remaining']);

        // 6. Tanpa deadline
        $noDeadline = $this->calc->needToSave(200_000, null, $today);
        $this->assertSame('no_deadline', $noDeadline['state']);

        // 7. Sisa 0 walaupun deadline sudah lewat -> sudah selesai ('done')
        $done = $this->calc->needToSave(0, '2026-12-01', $today);
        $this->assertSame('done', $done['state']);

        // Peringatan tanggal non-blokir
        $warnings = $this->calc->goalWarnings('2026-12-20', '2026-12-25', $today);
        $this->assertContains('deadline_after_activity', $warnings);
        $this->assertContains('activity_past', $warnings);
    }

    public function test_highest_crossed_milestone_only_triggers_upward_and_picks_highest(): void
    {
        $this->assertNull($this->calc->highestCrossedMilestone(null, 50));
        $this->assertNull($this->calc->highestCrossedMilestone(50, null));
        $this->assertNull($this->calc->highestCrossedMilestone(0, 24));
        $this->assertSame(25, $this->calc->highestCrossedMilestone(0, 25));
        $this->assertNull($this->calc->highestCrossedMilestone(25, 49));
        $this->assertSame(75, $this->calc->highestCrossedMilestone(20, 80));
        $this->assertSame(100, $this->calc->highestCrossedMilestone(10, 100));
        $this->assertNull($this->calc->highestCrossedMilestone(80, 40)); // turun tidak pernah memicu milestone
        $this->assertNull($this->calc->highestCrossedMilestone(50, 50)); // tetap tidak memicu milestone
    }

    public function test_charts_provider_handles_empty_single_multiple_over_100_no_target_and_no_deadline(): void
    {
        $names = [1 => 'Ilyasa', 2 => 'Wangi'];
        $today = '2026-12-26';

        // 1. Kasus kosong + tanpa target nominal + tanpa deadline
        $emptyCharts = $this->calc->charts(
            items: [],
            manualTarget: null,
            userIds: [1, 2],
            contributions: [],
            viewerId: 1,
            names: $names,
            deadline: null,
            today: $today,
        );

        $this->assertFalse($emptyCharts['total']['has_target']);
        $this->assertSame('0 0 320 32', $emptyCharts['total']['view_box']);
        $this->assertCount(2, $emptyCharts['people']['rows']);
        $this->assertFalse($emptyCharts['items']['has_bars']);
        $this->assertFalse($emptyCharts['cumulative']['has_data']);
        $this->assertNull($emptyCharts['cumulative']['target_line']);
        $this->assertNull($emptyCharts['cumulative']['deadline_line']);
        $this->assertSame('Deadline belum diatur.', $this->calc->timeRemainingLabel(null, 0, null, $today));

        // 2. Kasus satu setoran (tanpa deadline berbeda -> rentang tanggal diperluas aman, 1 titik)
        $singleCharts = $this->calc->charts(
            items: [
                ['id' => 1, 'name' => 'Ongkos kereta eksekutif sangat panjang sekali namanya supaya dipotong rapi', 'estimated' => 1_000_000, 'actual' => null, 'shares' => [1 => 60, 2 => 40]],
            ],
            manualTarget: null,
            userIds: [1, 2],
            contributions: [
                ['id' => 10, 'user_id' => 1, 'amount' => 400_000, 'date' => '2026-12-26'],
            ],
            viewerId: 1,
            names: $names,
            deadline: null,
            today: $today,
        );

        $this->assertTrue($singleCharts['total']['has_target']);
        $this->assertSame(316, $singleCharts['total']['segments']['me']['width'] + $singleCharts['total']['segments']['partner']['width'] + $singleCharts['total']['segments']['remain']['width']);
        $this->assertTrue($singleCharts['items']['has_bars']);
        $this->assertLessThanOrEqual(28, mb_strlen($singleCharts['items']['bars'][0]['short_name'], 'UTF-8'));
        $this->assertTrue($singleCharts['cumulative']['has_data']);
        $this->assertCount(1, $singleCharts['cumulative']['points']);
        $this->assertNotSame(
            $singleCharts['cumulative']['axis_dates']['start']['iso'],
            $singleCharts['cumulative']['axis_dates']['end']['iso']
        );
        $this->assertNotNull($singleCharts['cumulative']['target_line']);
        $this->assertNull($singleCharts['cumulative']['deadline_line']);

        // 3. Kasus banyak setoran (input tidak urut tanggal) + kelebihan di atas 100 persen + ada deadline
        $overCharts = $this->calc->charts(
            items: [
                ['id' => 1, 'name' => 'Penginapan', 'estimated' => 600_000, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
                ['id' => 2, 'name' => 'Tiket masuk', 'estimated' => 400_000, 'actual' => null, 'shares' => [2 => 100]],
            ],
            manualTarget: null,
            userIds: [1, 2],
            contributions: [
                ['id' => 3, 'user_id' => 2, 'amount' => 700_000, 'date' => '2027-01-10'],
                ['id' => 1, 'user_id' => 1, 'amount' => 300_000, 'date' => '2026-12-28'],
                ['id' => 2, 'user_id' => 2, 'amount' => 500_000, 'date' => '2027-01-03'],
            ],
            viewerId: 1,
            names: $names,
            deadline: '2027-01-20',
            today: $today,
        );

        // Total terkumpul 1.500.000 dari target 1.000.000 (150%, lebih 500.000)
        $this->assertSame(100, $overCharts['total']['progress_percent']);
        $this->assertSame(500_000, $overCharts['total']['excess']);
        $this->assertSame(0, $overCharts['total']['segments']['remain']['width']);
        $this->assertSame(316, $overCharts['total']['segments']['me']['width'] + $overCharts['total']['segments']['partner']['width']);

        // Chart per orang: Wangi setor 1.200.000 dari kewajiban 700.000 (> 100%) -> skala > 100 & penanda 100% bergeser ke kiri dari tepi kanan
        $this->assertGreaterThan(100, $overCharts['people']['scale_max_percent']);
        $this->assertLessThan(316, $overCharts['people']['marker_x']);

        // Chart kumulatif: 3 titik urut kronologis (300rb -> 800rb -> 1,5jt), titik terakhir berada di atas garis target (y lebih kecil)
        $pts = $overCharts['cumulative']['points'];
        $this->assertCount(3, $pts);
        $this->assertSame([300_000, 800_000, 1_500_000], array_column($pts, 'cumulative'));
        $this->assertNotNull($overCharts['cumulative']['target_line']);
        $this->assertNotNull($overCharts['cumulative']['deadline_line']);
        $this->assertLessThan($overCharts['cumulative']['target_line']['y'], $pts[2]['y']);
    }
}
