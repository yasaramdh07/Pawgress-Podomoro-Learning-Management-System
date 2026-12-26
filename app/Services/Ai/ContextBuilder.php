<?php

namespace App\Services\Ai;

use App\Models\Event;
use App\Models\FocusSession;
use App\Models\Schedule;
use App\Models\StudyNote;
use App\Models\Task;
use App\Models\User;
use App\Services\StatsService;
use App\Services\StreakService;
use App\Services\SubjectService;
use Illuminate\Support\Str;

class ContextBuilder
{
    public function __construct(
        private readonly StatsService $statsService,
        private readonly StreakService $streakService,
        private readonly SubjectService $subjectService,
    ) {}

    /**
     * Susun konteks teks ringkas dari 14 hari terakhir milik pemanggil + progres agregat pasangan.
     * Item bertanda is_private = true TIDAK pernah dimasukkan.
     */
    public function build(User $user): string
    {
        $nowJkt = jkt();
        $start14Jkt = $nowJkt->copy()->subDays(13)->startOfDay();
        $start14Utc = $start14Jkt->copy()->utc();
        $start7Utc = $nowJkt->copy()->subDays(6)->startOfDay()->utc();
        $ahead14Jkt = $nowJkt->copy()->addDays(13)->endOfDay();

        $level = $this->statsService->levelProgress($user);
        $streak = $this->streakService->statusFor($user);
        $weeklyMinutes = $this->statsService->weeklyFocusMinutes($user);

        $lines = [];
        $lines[] = "Pengguna: {$user->name}";
        $lines[] = 'Waktu sekarang (WIB): ' . $nowJkt->locale('id')->translatedFormat('l, j F Y H:i');
        $lines[] = sprintf(
            'Statistik: Level %d (%d XP), streak saat ini %d hari (rekor %d hari), fokus minggu ini (Senin-Minggu) %d menit.',
            $level['level'],
            $level['total_xp'],
            $streak['current'],
            $streak['longest'],
            $weeklyMinutes
        );

        // Sesi fokus 14 hari terakhir (task privat tidak ikut dimuat)
        $sessions = FocusSession::query()
            ->with(['task' => fn ($q) => $q->where('is_private', false)->select('id', 'title')])
            ->where('user_id', $user->getKey())
            ->where('status', '!=', FocusSession::STATUS_ACTIVE)
            ->where('started_at', '>=', $start14Utc)
            ->latest('started_at')
            ->get();

        $focus14Min = 0;
        $focus7Min = 0;
        $subjectTotals = [];

        foreach ($sessions as $session) {
            $minutes = $session->actualFocusMinutes();
            $focus14Min += $minutes;
            if ($session->started_at && $session->started_at->gte($start7Utc)) {
                $focus7Min += $minutes;
            }

            $normalized = $this->subjectService->normalize((string) $session->subject);
            if ($normalized !== '') {
                $key = $this->subjectService->key($normalized);
                if (! isset($subjectTotals[$key])) {
                    $subjectTotals[$key] = ['name' => $normalized, 'minutes' => 0];
                }
                $subjectTotals[$key]['minutes'] += $minutes;
            }
        }

        usort($subjectTotals, static fn (array $a, array $b): int => $b['minutes'] <=> $a['minutes']);

        $lines[] = "Ringkasan fokus: 7 hari terakhir = {$focus7Min} menit; 14 hari terakhir = {$focus14Min} menit ({$sessions->count()} sesi).";

        if ($subjectTotals !== []) {
            $topParts = array_map(
                static fn (array $row): string => "{$row['name']} ({$row['minutes']}m)",
                array_slice($subjectTotals, 0, 5)
            );
            $lines[] = 'Mata pelajaran terbanyak 14 hari: ' . implode(', ', $topParts) . '.';
        }

        if ($sessions->isNotEmpty()) {
            $lines[] = 'Log sesi terbaru (maks 10):';
            foreach ($sessions->take(10) as $session) {
                $dateStr = $session->started_at ? jkt($session->started_at)->format('Y-m-d H:i') : '-';
                $topic = $this->subjectService->normalize((string) $session->subject);
                if ($topic === '' && $session->task) {
                    $topic = Str::limit($session->task->title, 50);
                }
                $topicLabel = $topic !== '' ? " [{$topic}]" : '';
                $lines[] = "- {$dateStr} WIB: {$session->actualFocusMinutes()}m{$topicLabel} ({$session->status})";
            }
        }

        // Tugas aktif non-privat milik pemanggil
        $tasks = Task::query()
            ->where('user_id', $user->getKey())
            ->where('is_private', false)
            ->where('status', '!=', Task::STATUS_DONE)
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->limit(12)
            ->get();

        $lines[] = 'Tugas aktif (non-privat):';
        if ($tasks->isEmpty()) {
            $lines[] = '- Tidak ada tugas aktif.';
        } else {
            foreach ($tasks as $task) {
                $deadline = $task->deadline
                    ? jkt($task->deadline)->format('Y-m-d H:i') . ' WIB'
                    : 'tanpa deadline';
                $title = Str::limit($this->cleanText($task->title), 80);
                $lines[] = "- [{$task->priority}|{$task->status}] {$title} (deadline: {$deadline})";
            }
        }

        // Jadwal rutin non-privat
        $schedules = Schedule::query()
            ->where('user_id', $user->getKey())
            ->where('is_private', false)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->limit(15)
            ->get();

        $lines[] = 'Jadwal rutin mingguan (non-privat):';
        if ($schedules->isEmpty()) {
            $lines[] = '- Belum ada jadwal rutin.';
        } else {
            foreach ($schedules as $schedule) {
                $day = Schedule::DAYS[$schedule->day_of_week] ?? (string) $schedule->day_of_week;
                $start = substr((string) $schedule->start_time, 0, 5);
                $end = substr((string) $schedule->end_time, 0, 5);
                $title = Str::limit($this->cleanText($schedule->title), 60);
                $lines[] = "- {$day} {$start}-{$end}: {$title}";
            }
        }

        // Agenda sekali jalan non-privat (14 hari terakhir s/d 14 hari ke depan; agenda Celengan dikecualikan)
        $events = Event::query()
            ->where('user_id', $user->getKey())
            ->where('is_private', false)
            ->whereNull('savings_goal_id')
            ->whereBetween('date', [$start14Jkt->toDateString(), $ahead14Jkt->toDateString()])
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        if ($events->isNotEmpty()) {
            $lines[] = 'Agenda terdekat (non-privat):';
            foreach ($events as $event) {
                $dateStr = $event->date?->format('Y-m-d') ?? '';
                $timeStr = $event->start_time ? substr((string) $event->start_time, 0, 5) : 'seharian';
                $title = Str::limit($this->cleanText($event->title), 60);
                $lines[] = "- {$dateStr} ({$timeStr}): {$title}";
            }
        }

        // Catatan belajar 14 hari terakhir (non-privat)
        $notes = StudyNote::query()
            ->where('user_id', $user->getKey())
            ->where('is_private', false)
            ->where('created_at', '>=', $start14Utc)
            ->latest('created_at')
            ->limit(8)
            ->get();

        if ($notes->isNotEmpty()) {
            $lines[] = 'Catatan belajar 14 hari (non-privat):';
            foreach ($notes as $note) {
                $dateStr = jkt($note->created_at)->format('Y-m-d');
                $subject = $this->cleanText($note->subject);
                $material = Str::limit($this->cleanText($note->material), 50);
                $snippet = Str::limit($this->cleanText($note->content), 120);
                $lines[] = "- {$dateStr} [{$subject}] {$material} ({$note->progress_percent}%): {$snippet}";
            }
        }

        // Hanya progres agregat pasangan (tanpa item individual pasangan)
        $partner = $user->partner();
        if ($partner) {
            $partnerLevel = $this->statsService->levelProgress($partner);
            $partnerStreak = $this->streakService->statusFor($partner);
            $partnerWeekly = $this->statsService->weeklyFocusMinutes($partner);
            $lines[] = sprintf(
                'Progres agregat pasangan (%s): Level %d, streak %d hari, fokus minggu ini %d menit.',
                $partner->name,
                $partnerLevel['level'],
                $partnerStreak['current'],
                $partnerWeekly
            );
        }

        $result = implode("\n", $lines);
        $maxChars = max(500, (int) config('pawgress.gemini.context_max_chars', 6000));

        if (mb_strlen($result, 'UTF-8') > $maxChars) {
            $suffix = "\n...[dipotong]";
            $sliceLen = max(0, $maxChars - mb_strlen($suffix, 'UTF-8'));
            $result = mb_substr($result, 0, $sliceLen, 'UTF-8') . $suffix;
        }

        return $result;
    }

    private function cleanText(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value)) ?? '';
    }
}
