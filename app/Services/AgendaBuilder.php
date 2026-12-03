<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AgendaBuilder
{
    /**
     * Build a multi-day agenda combining weekly routines, one-off events, and task deadlines
     * using Asia/Jakarta calendar day boundaries.
     *
     * @return array<int, array{
     *     date: string,
     *     label: string,
     *     is_today: bool,
     *     items: array<int, array<string, mixed>>
     * }>
     */
    public function build(User $user, int $days = 7, bool $includePartner = false, ?Carbon $startDate = null): array
    {
        $dayCount = max(1, min(14, $days));
        $start = ($startDate ? jkt($startDate) : jkt_today())->startOfDay();
        $end = $start->copy()->addDays($dayCount - 1)->endOfDay();
        $todayKey = jkt_today()->toDateString();

        $schedulesByDay = $this->loadSchedules($user, $includePartner)
            ->groupBy('day_of_week');

        $eventsByDate = $this->loadEvents($user, $start, $end, $includePartner)
            ->groupBy(fn (Event $event) => $event->date->format('Y-m-d'));

        $tasksByDate = $this->loadTasks($user, $start, $end, $includePartner)
            ->groupBy(fn (Task $task) => jkt($task->deadline)->toDateString());

        $result = [];

        for ($offset = 0; $offset < $dayCount; $offset++) {
            $day = $start->copy()->addDays($offset);
            $dateKey = $day->toDateString();
            $isoDay = $day->dayOfWeekIso;

            $items = [];

            foreach ($schedulesByDay->get($isoDay, collect()) as $schedule) {
                $items[] = $this->mapSchedule($schedule, $user);
            }

            foreach ($eventsByDate->get($dateKey, collect()) as $event) {
                $items[] = $this->mapEvent($event, $user);
            }

            foreach ($tasksByDate->get($dateKey, collect()) as $task) {
                $items[] = $this->mapTask($task, $user);
            }

            $items = $this->sortItems($items);
            $this->markOverlaps($items);

            $result[] = [
                'date' => $dateKey,
                'label' => $day->copy()->locale('id')->translatedFormat('l, j M Y'),
                'is_today' => $dateKey === $todayKey,
                'items' => $items,
            ];
        }

        return $result;
    }

    /**
     * Get today's agenda entries (own items only) for the dashboard card.
     *
     * @return array<int, array<string, mixed>>
     */
    public function todayForDashboard(User $user): array
    {
        $days = $this->build($user, days: 1, includePartner: false);

        return $days[0]['items'] ?? [];
    }

    /**
     * @return Collection<int, Schedule>
     */
    private function loadSchedules(User $user, bool $includePartner): Collection
    {
        $query = Schedule::query()->with('user:id,name,username,avatar_path');

        if ($includePartner) {
            $query->visibleTo($user);
        } else {
            $query->where('user_id', $user->getKey());
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Event>
     */
    private function loadEvents(User $user, Carbon $start, Carbon $end, bool $includePartner): Collection
    {
        $query = Event::query()
            ->with('user:id,name,username,avatar_path')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()]);

        if ($includePartner) {
            $query->visibleTo($user);
        } else {
            $query->where('user_id', $user->getKey());
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Task>
     */
    private function loadTasks(User $user, Carbon $start, Carbon $end, bool $includePartner): Collection
    {
        $query = Task::query()
            ->with('user:id,name,username,avatar_path')
            ->where('status', '!=', Task::STATUS_DONE)
            ->whereNotNull('deadline')
            ->whereBetween('deadline', [$start->copy()->utc(), $end->copy()->utc()]);

        if ($includePartner) {
            $query->visibleTo($user);
        } else {
            $query->where('user_id', $user->getKey());
        }

        return $query->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSchedule(Schedule $schedule, User $viewer): array
    {
        $startMin = $this->timeToMinutes($schedule->start_time);
        $endMin = $this->timeToMinutes($schedule->end_time);
        $isPartner = $schedule->user_id !== $viewer->id;

        return [
            'source' => 'schedule',
            'source_rank' => 0,
            'source_label' => $schedule->typeLabel(),
            'id' => $schedule->id,
            'title' => $schedule->title,
            'notes' => null,
            'has_time' => true,
            'start_minute' => $startMin,
            'end_minute' => $endMin,
            'time_label' => "{$schedule->start_time} - {$schedule->end_time}",
            'short_time' => $schedule->start_time,
            'is_private' => $schedule->is_private,
            'is_partner' => $isPartner,
            'owner_name' => $schedule->user->name,
            'owner_avatar' => $schedule->user->avatarUrl(),
            'is_overlapping' => false,
            'url' => $isPartner ? null : route('schedules.edit', $schedule),
            'delete_url' => $isPartner ? null : route('schedules.destroy', $schedule),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapEvent(Event $event, User $viewer): array
    {
        $hasTime = $event->start_time !== null && $event->start_time !== '';
        $startMin = $hasTime ? $this->timeToMinutes($event->start_time) : PHP_INT_MAX;
        $endMin = ($hasTime && $event->end_time) ? $this->timeToMinutes($event->end_time) : null;
        $isPartner = $event->user_id !== $viewer->id;

        $timeLabel = 'Sepanjang hari';
        $shortTime = 'Harian';
        if ($hasTime) {
            $timeLabel = $event->end_time
                ? "{$event->start_time} - {$event->end_time}"
                : $event->start_time;
            $shortTime = $event->start_time;
        }

        return [
            'source' => 'event',
            'source_rank' => 1,
            'source_label' => 'Agenda',
            'id' => $event->id,
            'title' => $event->title,
            'notes' => $event->notes,
            'has_time' => $hasTime,
            'start_minute' => $startMin,
            'end_minute' => $endMin,
            'time_label' => $timeLabel,
            'short_time' => $shortTime,
            'is_private' => $event->is_private,
            'is_partner' => $isPartner,
            'owner_name' => $event->user->name,
            'owner_avatar' => $event->user->avatarUrl(),
            'is_overlapping' => false,
            'url' => $isPartner ? null : route('events.edit', $event),
            'delete_url' => $isPartner ? null : route('events.destroy', $event),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapTask(Task $task, User $viewer): array
    {
        $deadlineJkt = jkt($task->deadline);
        $timeStr = $deadlineJkt->format('H:i');
        $startMin = $this->timeToMinutes($timeStr);
        $isPartner = $task->user_id !== $viewer->id;

        return [
            'source' => 'task',
            'source_rank' => 2,
            'source_label' => 'Deadline',
            'id' => $task->id,
            'title' => $task->title,
            'notes' => null,
            'has_time' => true,
            'start_minute' => $startMin,
            'end_minute' => null,
            'time_label' => "Deadline {$timeStr}",
            'short_time' => $timeStr,
            'is_private' => $task->is_private,
            'is_partner' => $isPartner,
            'owner_name' => $task->user->name,
            'owner_avatar' => $task->user->avatarUrl(),
            'is_overlapping' => false,
            'url' => route('tasks.show', $task),
            'delete_url' => null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function sortItems(array $items): array
    {
        usort($items, function (array $a, array $b): int {
            if ($a['has_time'] !== $b['has_time']) {
                return $a['has_time'] ? -1 : 1;
            }

            if ($a['start_minute'] !== $b['start_minute']) {
                return $a['start_minute'] <=> $b['start_minute'];
            }

            $aEnd = $a['end_minute'] ?? $a['start_minute'];
            $bEnd = $b['end_minute'] ?? $b['start_minute'];
            if ($aEnd !== $bEnd) {
                return $aEnd <=> $bEnd;
            }

            if ($a['source_rank'] !== $b['source_rank']) {
                return $a['source_rank'] <=> $b['source_rank'];
            }

            return strcmp((string) $a['title'], (string) $b['title']);
        });

        return $items;
    }

    /**
     * Flag timed items in a day that overlap with another timed item.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function markOverlaps(array &$items): void
    {
        $count = count($items);

        for ($i = 0; $i < $count; $i++) {
            if (! $items[$i]['has_time']) {
                continue;
            }

            for ($j = $i + 1; $j < $count; $j++) {
                if (! $items[$j]['has_time']) {
                    continue;
                }

                if ($this->itemsOverlap($items[$i], $items[$j])) {
                    $items[$i]['is_overlapping'] = true;
                    $items[$j]['is_overlapping'] = true;
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function itemsOverlap(array $a, array $b): bool
    {
        $aStart = (int) $a['start_minute'];
        $aEnd = $a['end_minute'] !== null ? (int) $a['end_minute'] : null;
        $bStart = (int) $b['start_minute'];
        $bEnd = $b['end_minute'] !== null ? (int) $b['end_minute'] : null;

        // Both have bounded intervals: touching endpoints (e.g. 09:00-10:00 and 10:00-11:00) do not overlap.
        if ($aEnd !== null && $bEnd !== null) {
            return $aStart < $bEnd && $bStart < $aEnd;
        }

        // Point vs Interval
        if ($aEnd !== null && $bEnd === null) {
            return $bStart >= $aStart && $bStart < $aEnd;
        }

        if ($aEnd === null && $bEnd !== null) {
            return $aStart >= $bStart && $aStart < $bEnd;
        }

        // Two point-in-time entries overlap when they occur at the exact same minute.
        return $aStart === $bStart;
    }

    private function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }
}
