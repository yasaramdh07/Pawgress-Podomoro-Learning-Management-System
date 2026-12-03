<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Collection;

class ScheduleService
{
    /**
     * Get weekly routine grid (Monday=1 .. Sunday=7), sorted by start_time.
     *
     * @return array<int, Collection<int, Schedule>>
     */
    public function weeklyGrid(User $user, bool $includePartner = false): array
    {
        $query = Schedule::query()
            ->with('user:id,name,username,avatar_path')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->orderBy('end_time');

        if ($includePartner) {
            $query->visibleTo($user);
        } else {
            $query->where('user_id', $user->getKey());
        }

        $grouped = $query->get()->groupBy('day_of_week');

        $grid = [];
        foreach (array_keys(Schedule::DAYS) as $dayNumber) {
            $grid[$dayNumber] = $grouped->get($dayNumber, collect())->values();
        }

        return $grid;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Schedule
    {
        return Schedule::create([
            'user_id' => $user->getKey(),
            'title' => trim((string) $data['title']),
            'type' => $data['type'],
            'day_of_week' => (int) $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'is_private' => (bool) ($data['is_private'] ?? false),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Schedule $schedule, array $data): Schedule
    {
        $schedule->update([
            'title' => trim((string) $data['title']),
            'type' => $data['type'],
            'day_of_week' => (int) $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'is_private' => (bool) ($data['is_private'] ?? false),
        ]);

        return $schedule->fresh();
    }

    public function delete(Schedule $schedule): void
    {
        $schedule->delete();
    }
}
