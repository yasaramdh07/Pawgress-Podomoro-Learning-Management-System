<?php

namespace App\Services\Notifications;

use App\Models\Event;
use App\Models\FocusSession;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

class DueReminderService
{
    public const LAST_RUN_CACHE_KEY = 'pawgress:notify_due:last_run_at';
    public const STALE_CRON_MINUTES = 10;

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    /**
     * Periksa dan kirim semua pengingat jatuh tempo (deadline tugas, timer, dan agenda).
     * Bila $dryRun = true, hanya mengembalikan daftar kandidat yang akan dikirim tanpa mengirim push,
     * tanpa menulis notification_logs, dan tanpa memperbarui status waktu cron.
     *
     * @return array{
     *   candidates: array<int, array{user_id: int, username: string, type: string, dedupe_key: string, description: string}>,
     *   sent: int,
     *   skipped: int
     * }
     */
    public function process(?CarbonInterface $now = null, bool $dryRun = false): array
    {
        $refNow = $now !== null ? CarbonImmutable::instance($now) : CarbonImmutable::now('UTC');

        if (! $dryRun) {
            $this->recordHeartbeat($refNow);
        }

        $candidates = [];
        $sent = 0;
        $skipped = 0;

        $this->processTaskDeadlines($refNow, $dryRun, $candidates, $sent, $skipped);
        $this->processTimers($refNow, $dryRun, $candidates, $sent, $skipped);
        $this->processAgendas($refNow, $dryRun, $candidates, $sent, $skipped);

        return [
            'candidates' => $candidates,
            'sent' => $sent,
            'skipped' => $skipped,
        ];
    }

    public function recordHeartbeat(?CarbonInterface $now = null): void
    {
        $epoch = ($now ?? now())->getTimestamp();
        Cache::forever(self::LAST_RUN_CACHE_KEY, $epoch);
    }

    /**
     * @return array{
     *   last_run_at: ?CarbonImmutable,
     *   label: string,
     *   is_stale: bool,
     *   warning: ?string
     * }
     */
    public function lastRunStatus(?CarbonInterface $now = null): array
    {
        $raw = Cache::get(self::LAST_RUN_CACHE_KEY);
        $epoch = is_numeric($raw) ? (int) $raw : null;

        return ReminderWindow::formatCronStatus(
            lastRunEpoch: $epoch,
            now: $now !== null ? CarbonImmutable::instance($now) : CarbonImmutable::now('UTC'),
            staleAfterMinutes: self::STALE_CRON_MINUTES,
        );
    }

    /**
     * @param  array<int, array{user_id: int, username: string, type: string, dedupe_key: string, description: string}>  $candidates
     */
    private function processTaskDeadlines(
        CarbonImmutable $now,
        bool $dryRun,
        array &$candidates,
        int &$sent,
        int &$skipped,
    ): void {
        $tasks = Task::query()
            ->with('user')
            ->where('status', '!=', Task::STATUS_DONE)
            ->whereNotNull('deadline')
            ->where('deadline', '>', $now)
            ->get();

        $tasksIndexUrl = route('tasks.index', [], false);

        foreach ($tasks as $task) {
            $owner = $task->user;
            if ($owner === null || $task->deadline === null) {
                continue;
            }

            $setting = $this->peekOrLoadSetting($owner, $dryRun);
            $matchedSlots = ReminderWindow::matchingTaskDeadlineSlots(
                deadline: $task->deadline,
                now: $now,
                enabledSlots: [
                    ReminderWindow::DEADLINE_SLOT_EVENING => (bool) $setting->deadline_evening,
                    ReminderWindow::DEADLINE_SLOT_2H => (bool) $setting->deadline_2h,
                    ReminderWindow::DEADLINE_SLOT_MORNING => (bool) $setting->deadline_morning,
                ],
                timezone: 'Asia/Jakarta',
            );

            foreach ($matchedSlots as $slot) {
                $dedupeKey = ReminderWindow::taskDedupeKey((int) $task->id, $slot, $task->deadline);
                $targetUrl = $tasksIndexUrl . '#task-' . $task->id;
                $tag = "task-deadline:{$task->id}:{$slot}";

                if ($dryRun) {
                    if ($this->wouldDispatchInDryRun($owner, $setting, NotificationLog::TYPE_TASK_DEADLINE, $dedupeKey, $now)) {
                        $candidates[] = [
                            'user_id' => (int) $owner->id,
                            'username' => (string) $owner->username,
                            'type' => NotificationLog::TYPE_TASK_DEADLINE,
                            'dedupe_key' => $dedupeKey,
                            'description' => "Deadline ({$slot}) tugas #{$task->id} untuk @{$owner->username}",
                        ];
                    }

                    continue;
                }

                $candidates[] = [
                    'user_id' => (int) $owner->id,
                    'username' => (string) $owner->username,
                    'type' => NotificationLog::TYPE_TASK_DEADLINE,
                    'dedupe_key' => $dedupeKey,
                    'description' => "Deadline ({$slot}) tugas #{$task->id} untuk @{$owner->username}",
                ];

                $res = $this->dispatcher->send(
                    user: $owner,
                    type: NotificationLog::TYPE_TASK_DEADLINE,
                    payload: fn (bool $hidePreview): NotificationPayload => NotificationTextBuilder::forTaskDeadline(
                        slot: $slot,
                        taskTitle: (string) $task->title,
                        hidePreview: $hidePreview,
                        url: $targetUrl,
                        tag: $tag,
                    ),
                    dedupeKey: $dedupeKey,
                    now: $now,
                );

                if ($res['status'] === NotificationLog::STATUS_SENT) {
                    $sent += $res['sent'];
                } else {
                    $skipped++;
                }
            }
        }
    }

    /**
     * @param  array<int, array{user_id: int, username: string, type: string, dedupe_key: string, description: string}>  $candidates
     */
    private function processTimers(
        CarbonImmutable $now,
        bool $dryRun,
        array &$candidates,
        int &$sent,
        int &$skipped,
    ): void {
        // Hanya sesi aktif yang tidak dijeda; server TIDAK mengubah atau memajukan fase sesi.
        $sessions = FocusSession::query()
            ->with('user')
            ->where('status', FocusSession::STATUS_ACTIVE)
            ->whereNull('paused_remaining_sec')
            ->whereNotNull('phase_ends_at')
            ->get();

        $timerUrl = route('timer.index', [], false);

        foreach ($sessions as $session) {
            $owner = $session->user;
            if ($owner === null || $session->phase_ends_at === null) {
                continue;
            }

            if (! ReminderWindow::isTimerPhaseDue(
                phaseEndsAt: $session->phase_ends_at,
                now: $now,
                isActive: $session->isActive(),
                isPaused: $session->isPaused(),
            )) {
                continue;
            }

            $phase = (string) $session->phase;
            $dedupeKey = ReminderWindow::timerDedupeKey((int) $session->id, $phase, $session->phase_ends_at);
            $tag = "timer:{$session->id}";

            if ($dryRun) {
                $setting = $this->peekOrLoadSetting($owner, true);
                if ($this->wouldDispatchInDryRun($owner, $setting, NotificationLog::TYPE_TIMER, $dedupeKey, $now)) {
                    $candidates[] = [
                        'user_id' => (int) $owner->id,
                        'username' => (string) $owner->username,
                        'type' => NotificationLog::TYPE_TIMER,
                        'dedupe_key' => $dedupeKey,
                        'description' => "Timer ({$phase}) sesi #{$session->id} untuk @{$owner->username}",
                    ];
                }

                continue;
            }

            $candidates[] = [
                'user_id' => (int) $owner->id,
                'username' => (string) $owner->username,
                'type' => NotificationLog::TYPE_TIMER,
                'dedupe_key' => $dedupeKey,
                'description' => "Timer ({$phase}) sesi #{$session->id} untuk @{$owner->username}",
            ];

            $res = $this->dispatcher->send(
                user: $owner,
                type: NotificationLog::TYPE_TIMER,
                payload: fn (): NotificationPayload => NotificationTextBuilder::forTimer(
                    endedPhase: $phase,
                    url: $timerUrl,
                    tag: $tag,
                ),
                dedupeKey: $dedupeKey,
                now: $now,
            );

            if ($res['status'] === NotificationLog::STATUS_SENT) {
                $sent += $res['sent'];
            } else {
                $skipped++;
            }
        }
    }

    /**
     * @param  array<int, array{user_id: int, username: string, type: string, dedupe_key: string, description: string}>  $candidates
     */
    private function processAgendas(
        CarbonImmutable $now,
        bool $dryRun,
        array &$candidates,
        int &$sent,
        int &$skipped,
    ): void {
        $todayJkt = $now->setTimezone('Asia/Jakarta')->toDateString();

        // Agenda tertaut Celengan (savings_goal_id != null) dikecualikan agar Celengan tidak pernah masuk notifikasi.
        $events = Event::query()
            ->with('user')
            ->whereNull('savings_goal_id')
            ->whereNotNull('start_time')
            ->whereDate('date', $todayJkt)
            ->get();

        if ($events->isEmpty()) {
            return;
        }

        $workspaceUsers = User::query()->orderBy('id')->limit(2)->get();
        $agendaUrl = route('schedules.index', ['tab' => 'agenda'], false);

        foreach ($events as $event) {
            if ($event->isLinkedToSavings() || $event->date === null || $event->start_time === null) {
                continue;
            }

            $dateStr = $event->date->format('Y-m-d');
            $startTime = (string) $event->start_time;

            if (! ReminderWindow::isAgendaDue($dateStr, $startTime, $now, 'Asia/Jakarta')) {
                continue;
            }

            $dedupeKey = ReminderWindow::agendaDedupeKey((int) $event->id, $dateStr, $startTime);
            $tag = "agenda:{$event->id}";

            $recipients = $event->is_shared
                ? $workspaceUsers
                : collect([$event->user])->filter();

            foreach ($recipients as $recipient) {
                if (! $recipient instanceof User) {
                    continue;
                }

                if ($dryRun) {
                    $setting = $this->peekOrLoadSetting($recipient, true);
                    if ($this->wouldDispatchInDryRun($recipient, $setting, NotificationLog::TYPE_AGENDA, $dedupeKey, $now)) {
                        $candidates[] = [
                            'user_id' => (int) $recipient->id,
                            'username' => (string) $recipient->username,
                            'type' => NotificationLog::TYPE_AGENDA,
                            'dedupe_key' => $dedupeKey,
                            'description' => "Agenda #{$event->id} ({$dateStr} {$startTime}) untuk @{$recipient->username}",
                        ];
                    }

                    continue;
                }

                $candidates[] = [
                    'user_id' => (int) $recipient->id,
                    'username' => (string) $recipient->username,
                    'type' => NotificationLog::TYPE_AGENDA,
                    'dedupe_key' => $dedupeKey,
                    'description' => "Agenda #{$event->id} ({$dateStr} {$startTime}) untuk @{$recipient->username}",
                ];

                $res = $this->dispatcher->send(
                    user: $recipient,
                    type: NotificationLog::TYPE_AGENDA,
                    payload: fn (bool $hidePreview): NotificationPayload => NotificationTextBuilder::forAgenda(
                        eventTitle: (string) $event->title,
                        hidePreview: $hidePreview,
                        url: $agendaUrl,
                        tag: $tag,
                    ),
                    dedupeKey: $dedupeKey,
                    now: $now,
                );

                if ($res['status'] === NotificationLog::STATUS_SENT) {
                    $sent += $res['sent'];
                } else {
                    $skipped++;
                }
            }
        }
    }

    /**
     * Saat --dry-run, jangan menulis baris baru ke notification_settings bila pengguna belum pernah membukanya.
     */
    private function peekOrLoadSetting(User $user, bool $dryRun): NotificationSetting
    {
        if (! $dryRun) {
            return NotificationSetting::forUser($user);
        }

        $existing = NotificationSetting::query()->where('user_id', $user->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $defaults = config('pawgress.push.defaults', []);

        return new NotificationSetting([
            'user_id' => $user->id,
            'alert' => (bool) ($defaults['alert'] ?? true),
            'message' => (bool) ($defaults['message'] ?? true),
            'task_deadline' => (bool) ($defaults['task_deadline'] ?? true),
            'timer' => (bool) ($defaults['timer'] ?? true),
            'agenda' => (bool) ($defaults['agenda'] ?? false),
            'deadline_evening' => (bool) ($defaults['deadline_evening'] ?? true),
            'deadline_2h' => (bool) ($defaults['deadline_2h'] ?? true),
            'deadline_morning' => (bool) ($defaults['deadline_morning'] ?? false),
            'quiet_enabled' => (bool) ($defaults['quiet_enabled'] ?? true),
            'quiet_start' => (string) ($defaults['quiet_start'] ?? '22:00'),
            'quiet_end' => (string) ($defaults['quiet_end'] ?? '06:00'),
            'hide_preview' => (bool) ($defaults['hide_preview'] ?? false),
        ]);
    }

    private function wouldDispatchInDryRun(
        User $user,
        NotificationSetting $setting,
        string $type,
        string $dedupeKey,
        CarbonImmutable $now,
    ): bool {
        if (! $setting->isTypeEnabled($type)) {
            return false;
        }

        if (QuietHours::isQuiet($now, (string) $setting->quiet_start, (string) $setting->quiet_end, 'Asia/Jakarta', (bool) $setting->quiet_enabled)) {
            return false;
        }

        return ! NotificationLog::query()
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->where('dedupe_key', $dedupeKey)
            ->exists();
    }
}
