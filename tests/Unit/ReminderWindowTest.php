<?php

namespace Tests\Unit;

use App\Services\Notifications\ReminderWindow;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ReminderWindowTest extends TestCase
{
    private function allDeadlineSlots(): array
    {
        return [
            ReminderWindow::DEADLINE_SLOT_EVENING => true,
            ReminderWindow::DEADLINE_SLOT_2H => true,
            ReminderWindow::DEADLINE_SLOT_MORNING => true,
        ];
    }

    public function test_task_deadline_evening_2h_and_morning_slots_respect_30_minute_window_boundaries(): void
    {
        // Deadline: 2027-01-10 14:00 WIB (07:00 UTC)
        $deadline = CarbonImmutable::parse('2027-01-10 14:00:00', 'Asia/Jakarta')->utc();

        // 1. Slot malam sebelumnya (2027-01-09 19:00 WIB):
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-09 18:59:59', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
        $this->assertSame(
            ['evening'],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-09 19:00:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
        // 29 menit di dalam jendela -> YA
        $this->assertSame(
            ['evening'],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-09 19:29:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
        // Tepat 30 menit & 31 menit -> TIDAK
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-09 19:30:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-09 19:31:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );

        // 2. Slot pagi hari-H (2027-01-10 07:30 WIB): 29 menit ya, 31 menit tidak
        $this->assertSame(
            ['morning'],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-10 07:59:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-10 08:01:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );

        // 3. Slot 2 jam sebelum (2027-01-10 12:00 WIB): 29 menit ya, 31 menit tidak
        $this->assertSame(
            ['2h'],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-10 12:29:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $deadline,
                CarbonImmutable::parse('2027-01-10 12:31:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );
    }

    public function test_date_only_deadline_skips_2h_slot_and_slots_after_deadline_are_skipped(): void
    {
        // Deadline tanpa jam (tersimpan 00:00 WIB pada 2027-01-10)
        $dateOnlyDeadline = CarbonImmutable::parse('2027-01-10 00:00:00', 'Asia/Jakarta')->utc();

        // Pukul 22:10 malam sebelumnya (2 jam sebelum 00:00) TIDAK boleh memicu slot 2h
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $dateOnlyDeadline,
                CarbonImmutable::parse('2027-01-09 22:10:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );

        // Tetapi slot malam sebelumnya pukul 19:10 tetap aktif
        $this->assertSame(
            ['evening'],
            ReminderWindow::matchingTaskDeadlineSlots(
                $dateOnlyDeadline,
                CarbonImmutable::parse('2027-01-09 19:10:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );

        // Deadline pukul 07:15 pagi -> slot pagi 07:30 jatuh SETELAH deadline sehingga wajib dilewati
        $earlyDeadline = CarbonImmutable::parse('2027-01-10 07:15:00', 'Asia/Jakarta')->utc();
        $this->assertSame(
            [],
            ReminderWindow::matchingTaskDeadlineSlots(
                $earlyDeadline,
                CarbonImmutable::parse('2027-01-10 07:35:00', 'Asia/Jakarta')->utc(),
                $this->allDeadlineSlots()
            )
        );

        // Mengubah deadline menghasilkan kunci anti-dobel baru
        $keyBefore = ReminderWindow::taskDedupeKey(42, '2h', $earlyDeadline);
        $keyAfter = ReminderWindow::taskDedupeKey(42, '2h', $earlyDeadline->addHour());
        $this->assertNotSame($keyBefore, $keyAfter);
    }

    public function test_timer_due_window_boundaries_and_paused_guard(): void
    {
        $endsAt = CarbonImmutable::parse('2027-01-10 06:00:00', 'UTC');

        // 19 detik -> TIDAK; 20 detik -> TIDAK; 21 detik -> YA
        $this->assertFalse(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addSeconds(19), true, false));
        $this->assertFalse(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addSeconds(20), true, false));
        $this->assertTrue(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addSeconds(21), true, false));

        // 14m59s -> YA; 15m -> TIDAK; 16m -> TIDAK
        $this->assertTrue(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addSeconds(899), true, false));
        $this->assertFalse(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addMinutes(15), true, false));
        $this->assertFalse(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addMinutes(16), true, false));

        // Sesi dijeda atau tidak aktif -> TIDAK
        $this->assertFalse(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addSeconds(45), true, true));
        $this->assertFalse(ReminderWindow::isTimerPhaseDue($endsAt, $endsAt->addSeconds(45), false, false));
    }

    public function test_agenda_due_window_and_cron_status_formatting(): void
    {
        // Agenda 2027-01-10 pukul 10:00 WIB -> slot 09:30 s/d 09:59:59 WIB
        $this->assertFalse(ReminderWindow::isAgendaDue(
            '2027-01-10',
            '10:00',
            CarbonImmutable::parse('2027-01-10 09:29:59', 'Asia/Jakarta')->utc()
        ));
        $this->assertTrue(ReminderWindow::isAgendaDue(
            '2027-01-10',
            '10:00',
            CarbonImmutable::parse('2027-01-10 09:30:00', 'Asia/Jakarta')->utc()
        ));
        $this->assertTrue(ReminderWindow::isAgendaDue(
            '2027-01-10',
            '10:00:00',
            CarbonImmutable::parse('2027-01-10 09:59:00', 'Asia/Jakarta')->utc()
        ));
        $this->assertFalse(ReminderWindow::isAgendaDue(
            '2027-01-10',
            '10:00',
            CarbonImmutable::parse('2027-01-10 10:00:00', 'Asia/Jakarta')->utc()
        ));
        $this->assertFalse(ReminderWindow::isAgendaDue(
            '2027-01-10',
            null,
            CarbonImmutable::parse('2027-01-10 09:40:00', 'Asia/Jakarta')->utc()
        ));

        $this->assertSame('event:7:2027-01-10:10:00', ReminderWindow::agendaDedupeKey(7, '2027-01-10', '10:00:00'));

        // Format status cron: 2 menit lalu sehat; 11 menit lalu muncul peringatan
        $now = CarbonImmutable::parse('2027-01-10 05:00:00', 'UTC');
        $freshStatus = ReminderWindow::formatCronStatus($now->subMinutes(2)->getTimestamp(), $now);
        $this->assertSame('Pemeriksa pengingat terakhir berjalan: 2 menit lalu', $freshStatus['label']);
        $this->assertFalse($freshStatus['is_stale']);
        $this->assertNull($freshStatus['warning']);

        $staleStatus = ReminderWindow::formatCronStatus($now->subMinutes(11)->getTimestamp(), $now);
        $this->assertSame('Pemeriksa pengingat terakhir berjalan: 11 menit lalu', $staleStatus['label']);
        $this->assertTrue($staleStatus['is_stale']);
        $this->assertStringContainsString('Cron mungkin tidak berjalan', (string) $staleStatus['warning']);
    }
}
