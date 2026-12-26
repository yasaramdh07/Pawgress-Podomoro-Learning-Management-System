<?php

namespace App\Services\Savings;

use App\Models\Event;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Sinkronisasi satu arah dari target Celengan ke agenda berdua (tabel events).
 * Dipanggil dari SavingsGoalService, bukan dari controller.
 */
class GoalAgendaSync
{
    public const DEFAULT_NOTE = 'Dari Celengan';

    /**
     * Buat, perbarui, atau hapus agenda berdua berdasarkan tanggal kegiatan target.
     */
    public function sync(SavingsGoal $goal, User $actor): ?Event
    {
        $events = Event::query()
            ->where('savings_goal_id', $goal->getKey())
            ->orderBy('id')
            ->get();

        if ($goal->activity_date === null) {
            if ($events->isNotEmpty()) {
                Event::query()->where('savings_goal_id', $goal->getKey())->delete();
            }

            return null;
        }

        $dateStr = $goal->activity_date->format('Y-m-d');
        $title = trim((string) $goal->title);

        if ($events->isEmpty()) {
            return Event::query()->create([
                'user_id' => (int) $goal->created_by,
                'title' => $title,
                'date' => $dateStr,
                'start_time' => null,
                'end_time' => null,
                'notes' => self::DEFAULT_NOTE,
                'is_shared' => true,
                'is_private' => false,
                'savings_goal_id' => (int) $goal->getKey(),
                'updated_by' => (int) $actor->getKey(),
                'lock_version' => 0,
            ]);
        }

        /** @var Event $primary */
        $primary = $events->first();

        // Pastikan tidak pernah ada duplikat baris agenda untuk satu target yang sama
        if ($events->count() > 1) {
            $duplicateIds = $events->slice(1)->pluck('id')->all();
            Event::query()->whereIn('id', $duplicateIds)->delete();
        }

        $existingDate = $primary->date?->format('Y-m-d');
        $needsUpdate = $primary->title !== $title
            || $existingDate !== $dateStr
            || ! $primary->is_shared
            || $primary->is_private;

        if ($needsUpdate) {
            Event::query()
                ->whereKey($primary->getKey())
                ->update([
                    'title' => $title,
                    'date' => $dateStr,
                    'is_shared' => true,
                    'is_private' => false,
                    'updated_by' => (int) $actor->getKey(),
                    'lock_version' => DB::raw('lock_version + 1'),
                    'updated_at' => now(),
                ]);

            return $primary->fresh();
        }

        return $primary;
    }

    /**
     * Dipanggil saat target dihapus (soft delete).
     */
    public function onGoalDeleted(SavingsGoal $goal, bool $deleteLinkedAgenda = true): void
    {
        if ($deleteLinkedAgenda) {
            Event::query()->where('savings_goal_id', $goal->getKey())->delete();
        }
    }

    /**
     * Dipanggil saat target dipulihkan (restore): buat ulang agenda bila tanggal kegiatan masih ada.
     */
    public function onGoalRestored(SavingsGoal $goal, User $actor): ?Event
    {
        return $this->sync($goal, $actor);
    }
}
