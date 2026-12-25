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
        // Urutan key tidak memengaruhi: pengguna dengan ID terkecil (10) selalu menerima sisa 1 rupiah
        $portions = $this->calc->splitAmount(100_001, [25 => 50, 10 => 50]);

        $this->assertSame([10 => 50_001, 25 => 50_000], $portions);
        $this->assertSame(100_001, array_sum($portions));
    }

    public function test_sixty_forty_and_custom_splits_with_rounding_remainder(): void
    {
        // 100.003 x 60% = floor(60.001,8) = 60.001; 100.003 x 40% = floor(40.001,2) = 40.001; sisa 1 ke user 1
        $portions6040 = $this->calc->splitAmount(100_003, [1 => 60, 2 => 40]);
        $this->assertSame([1 => 60_002, 2 => 40_001], $portions6040);
        $this->assertSame(100_003, array_sum($portions6040));

        // 100.003 dengan 40% untuk user 1 dan 60% untuk user 2 -> sisa 1 tetap ke user ID terkecil (1)
        $portions4060 = $this->calc->splitAmount(100_003, [1 => 40, 2 => 60]);
        $this->assertSame([1 => 40_002, 2 => 60_001], $portions4060);
        $this->assertSame(100_003, array_sum($portions4060));

        // 101 dengan 33:67 -> floor 33 + floor 67 = 100, sisa 1 ke user 1 -> 34 + 67 = 101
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
            // 1. Satu penanggung (user 2 = 100%) -> user 1: 0, user 2: 300.000
            ['id' => 1, 'name' => 'Tiket kereta Wangi', 'estimated' => 300_000, 'actual' => 295_000, 'shares' => [2 => 100]],
            // 2. Berdua 50:50 angka ganjil -> user 1: 225.001, user 2: 225.000
            ['id' => 2, 'name' => 'Penginapan', 'estimated' => 450_001, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
            // 3. Kustom 60:40 dengan sisa pembulatan -> 150.003: 90.001 + 60.001 + sisa 1 ke user 1 = 90.002 & 60.001
            ['id' => 3, 'name' => 'Makan bareng', 'estimated' => 150_003, 'actual' => 160_003, 'shares' => [1 => 60, 2 => 40]],
            // 4. Keperluan tanpa perkiraan -> bagian keduanya 0, ditandai belum ada perkiraan
            ['id' => 4, 'name' => 'Oleh-oleh', 'estimated' => null, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
        ];

        $summary = $this->calc->summarize(
            items: $items,
            manualTarget: 2_000_000, // harus diabaikan karena ada keperluan berbudget
            userIds: [2, 1],
            contributions: [],
            deadline: '2027-01-22',
            today: '2026-12-25',
        );

        // Total target = 300.000 + 450.001 + 150.003 = 900.004
        $this->assertSame(900_004, $summary['target']);
        $this->assertSame('items', $summary['target_source']);
        $this->assertTrue($summary['manual_ignored']);

        // User 1 = 0 + 225.001 + 90.002 = 315.003
        // User 2 = 300.000 + 225.000 + 60.001 = 585.001
        // Jumlah kewajiban = 900.004 (tepat sampai rupiah)
        $this->assertSame(315_003, $summary['per_person'][1]['obligation']);
        $this->assertSame(585_001, $summary['per_person'][2]['obligation']);
        $this->assertSame(
            $summary['target'],
            $summary['per_person'][1]['obligation'] + $summary['per_person'][2]['obligation']
        );

        // Keperluan tanpa perkiraan & selisih aktual
        $this->assertSame(1, $summary['items_total']['unbudgeted_count']);
        $this->assertFalse($summary['items'][3]['has_estimate']);
        $this->assertSame([1 => 0, 2 => 0], $summary['items'][3]['portions']);
        $this->assertSame(-5_000, $summary['items'][0]['variance']);
        $this->assertNull($summary['items'][1]['variance']);
        $this->assertSame(10_000, $summary['items'][2]['variance']);

        // Sisa 28 hari = 4 minggu (<= 8 minggu -> per minggu): ceil(900.004 / 4) = 225.001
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

        // 121 hari -> 18 minggu (> 8 minggu) -> pakai bulan: ceil(121 / 30) = 5 bulan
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

    public function test_contributions_progress_excess_deadlines_and_warnings(): void
    {
        $items = [
            ['id' => 1, 'name' => 'Hotel', 'estimated' => 1_000_000, 'actual' => null, 'shares' => [1 => 50, 2 => 50]],
        ];
        $contributions = [
            ['user_id' => 1, 'amount' => 600_000],
            ['user_id' => 2, 'amount' => 550_000],
        ];

        $summary = $this->calc->summarize(
            items: $items,
            manualTarget: null,
            userIds: [1, 2],
            contributions: $contributions,
            deadline: '2027-01-10',
            today: '2026-12-25',
        );

        $this->assertSame(1_150_000, $summary['collected']);
        $this->assertSame(0, $summary['remaining']);
        $this->assertSame(150_000, $summary['excess']);
        $this->assertSame(100, $summary['progress_percent']);
        $this->assertTrue($summary['achieved']);
        $this->assertSame('done', $summary['need_to_save']['state']);
        $this->assertSame(100_000, $summary['per_person'][1]['excess']);
        $this->assertSame(50_000, $summary['per_person'][2]['excess']);

        // Overdue & tanpa deadline
        $overdue = $this->calc->needToSave(200_000, '2026-12-20', '2026-12-25');
        $this->assertSame('overdue', $overdue['state']);

        $noDeadline = $this->calc->needToSave(200_000, null, '2026-12-25');
        $this->assertSame('no_deadline', $noDeadline['state']);

        // Peringatan tanggal non-blokir
        $warnings = $this->calc->goalWarnings('2026-12-20', '2026-12-25', '2026-12-25');
        $this->assertContains('deadline_after_activity', $warnings);
        $this->assertContains('activity_past', $warnings);
    }
}
