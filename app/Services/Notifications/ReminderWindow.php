<?php

namespace App\Services\Notifications;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class ReminderWindow
{
    public const SLOT_WINDOW_MINUTES = 30;
    public const TIMER_MIN_ELAPSED_SECONDS = 20;
    public const TIMER_MAX_ELAPSED_SECONDS = 900; // 15 menit

    public const DEADLINE_SLOT_EVENING = 'evening';
    public const DEADLINE_SLOT_2H = '2h';
    public const DEADLINE_SLOT_MORNING = 'morning';

    /**
     * Tentukan daftar slot pengingat deadline tugas yang jatuh di dalam jendela 30 menit saat ini.
     * Aturan:
     * - Deadline harus masih di masa depan ($now < $deadline).
     * - Slot dikirim bila waktu_slot <= sekarang < waktu_slot + 30 menit DAN waktu_slot < deadline.
     * - Slot "2h" dilewati bila deadline tanpa jam (tersimpan pukul 00:00:00 Asia/Jakarta).
     *
     * @param  array{evening?: bool, '2h'?: bool, morning?: bool}  $enabledSlots
     * @return array<int, string>
     */
    public static function matchingTaskDeadlineSlots(
        CarbonInterface $deadline,
        CarbonInterface $now,
        array $enabledSlots,
        string $timezone = 'Asia/Jakarta',
    ): array {
        $nowJkt = CarbonImmutable::instance($now)->setTimezone($timezone);
        $deadlineJkt = CarbonImmutable::instance($deadline)->setTimezone($timezone);

        if (! $nowJkt->lessThan($deadlineJkt)) {
            return [];
        }

        $isDateOnly = $deadlineJkt->hour === 0
            && $deadlineJkt->minute === 0
            && $deadlineJkt->second === 0;

        $candidates = [];

        if (! empty($enabledSlots[self::DEADLINE_SLOT_EVENING])) {
            $candidates[self::DEADLINE_SLOT_EVENING] = $deadlineJkt->subDay()->setTime(19, 0, 0);
        }

        if (! empty($enabledSlots[self::DEADLINE_SLOT_MORNING])) {
            $candidates[self::DEADLINE_SLOT_MORNING] = $deadlineJkt->setTime(7, 30, 0);
        }

        if (! empty($enabledSlots[self::DEADLINE_SLOT_2H]) && ! $isDateOnly) {
            $candidates[self::DEADLINE_SLOT_2H] = $deadlineJkt->subHours(2);
        }

        $matched = [];
        foreach ($candidates as $slotName => $slotTime) {
            if (! $slotTime->lessThan($deadlineJkt)) {
                continue;
            }

            if (self::isWithinMinutesWindow($nowJkt, $slotTime, self::SLOT_WINDOW_MINUTES)) {
                $matched[] = $slotName;
            }
        }

        return $matched;
    }

    public static function taskDedupeKey(int $taskId, string $slot, CarbonInterface $deadline): string
    {
        return "task:{$taskId}:{$slot}:{$deadline->getTimestamp()}";
    }

    /**
     * Periksa apakah fase timer yang berakhir belum dilanjutkan oleh layar mana pun.
     * Dikirim hanya bila sesi aktif, tidak dijeda, dan 20 detik < selisih < 15 menit.
     */
    public static function isTimerPhaseDue(
        ?CarbonInterface $phaseEndsAt,
        CarbonInterface $now,
        bool $isActive,
        bool $isPaused,
    ): bool {
        if (! $isActive || $isPaused || $phaseEndsAt === null) {
            return false;
        }

        $elapsedSeconds = $now->getTimestamp() - $phaseEndsAt->getTimestamp();

        return $elapsedSeconds > self::TIMER_MIN_ELAPSED_SECONDS
            && $elapsedSeconds < self::TIMER_MAX_ELAPSED_SECONDS;
    }

    public static function timerDedupeKey(int $sessionId, string $phase, CarbonInterface $phaseEndsAt): string
    {
        return "timer:{$sessionId}:{$phase}:{$phaseEndsAt->getTimestamp()}";
    }

    /**
     * Periksa apakah agenda bertanggal $dateYmd dengan jam mulai $startTime berada di dalam
     * jendela pengingat [jam_mulai - 30 menit, jam_mulai) pada zona Asia/Jakarta.
     */
    public static function isAgendaDue(
        string $dateYmd,
        ?string $startTime,
        CarbonInterface $now,
        string $timezone = 'Asia/Jakarta',
    ): bool {
        $hhmm = self::normalizeTimeHhMm($startTime);
        if ($hhmm === null || preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($dateYmd)) !== 1) {
            return false;
        }

        $startJkt = CarbonImmutable::createFromFormat('Y-m-d H:i', trim($dateYmd) . ' ' . $hhmm, $timezone);
        if ($startJkt === false) {
            return false;
        }

        $slotJkt = $startJkt->setSecond(0)->subMinutes(30);
        $nowJkt = CarbonImmutable::instance($now)->setTimezone($timezone);

        return self::isWithinMinutesWindow($nowJkt, $slotJkt, self::SLOT_WINDOW_MINUTES);
    }

    public static function agendaDedupeKey(int $eventId, string $dateYmd, string $startTime): string
    {
        $hhmm = self::normalizeTimeHhMm($startTime) ?? trim($startTime);

        return 'event:' . $eventId . ':' . trim($dateYmd) . ':' . $hhmm;
    }

    public static function normalizeTimeHhMm(?string $time): ?string
    {
        if ($time === null) {
            return null;
        }

        $trimmed = trim($time);
        if ($trimmed === '') {
            return null;
        }

        $short = substr($trimmed, 0, 5);
        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $short) !== 1) {
            return null;
        }

        return $short;
    }

    public static function isWithinMinutesWindow(
        CarbonInterface $now,
        CarbonInterface $windowStart,
        int $windowMinutes = self::SLOT_WINDOW_MINUTES,
    ): bool {
        $start = CarbonImmutable::instance($windowStart);
        $end = $start->addMinutes($windowMinutes);

        return $start->lessThanOrEqualTo($now) && $now->lessThan($end);
    }

    /**
     * Format status waktu terakhir pemeriksa pengingat berjalan untuk ditampilkan di halaman Notifikasi.
     *
     * @return array{
     *   last_run_at: ?CarbonImmutable,
     *   label: string,
     *   is_stale: bool,
     *   warning: ?string
     * }
     */
    public static function formatCronStatus(?int $lastRunEpoch, CarbonInterface $now, int $staleAfterMinutes = 10): array
    {
        if ($lastRunEpoch === null || $lastRunEpoch <= 0) {
            return [
                'last_run_at' => null,
                'label' => 'Pemeriksa pengingat terakhir berjalan: belum pernah dijalankan',
                'is_stale' => true,
                'warning' => 'Cron mungkin tidak berjalan. Pastikan jadwal cron schedule:run sudah aktif di server.',
            ];
        }

        $lastRun = CarbonImmutable::createFromTimestamp($lastRunEpoch, 'UTC');
        $elapsedSec = max(0, $now->getTimestamp() - $lastRun->getTimestamp());

        if ($elapsedSec < 60) {
            $agoText = 'baru saja';
        } elseif ($elapsedSec < 3600) {
            $mins = (int) floor($elapsedSec / 60);
            $agoText = "{$mins} menit lalu";
        } elseif ($elapsedSec < 86400) {
            $hours = (int) floor($elapsedSec / 3600);
            $agoText = "{$hours} jam lalu";
        } else {
            $days = (int) floor($elapsedSec / 86400);
            $agoText = "{$days} hari lalu";
        }

        $isStale = $elapsedSec > ($staleAfterMinutes * 60);

        return [
            'last_run_at' => $lastRun,
            'label' => "Pemeriksa pengingat terakhir berjalan: {$agoText}",
            'is_stale' => $isStale,
            'warning' => $isStale ? 'Cron mungkin tidak berjalan.' : null,
        ];
    }
}
