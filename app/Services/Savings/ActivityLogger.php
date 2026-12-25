<?php

namespace App\Services\Savings;

use App\Models\SavingsActivityLog;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\User;
use App\Support\Money;

/**
 * Menulis savings_activity_logs dengan ringkasan manusiawi.
 */
class ActivityLogger
{
    public function __construct(private readonly SavingsWorkspace $workspace) {}

    /**
     * @param  array<string, mixed>|null  $changes
     */
    public function log(
        SavingsGoal|int $goal,
        User $actor,
        string $action,
        string $subjectType,
        ?int $subjectId,
        string $summary,
        ?array $changes = null,
    ): SavingsActivityLog {
        return SavingsActivityLog::query()->create([
            'goal_id' => $goal instanceof SavingsGoal ? $goal->getKey() : $goal,
            'user_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'summary' => $summary,
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }

    public function goalCreated(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'goal.created', 'goal', $goal->getKey(), 'membuat target ' . $goal->title);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function goalUpdated(SavingsGoal $goal, User $actor, array $before, array $after): ?SavingsActivityLog
    {
        $labels = [
            'title' => 'judul',
            'category' => 'kategori',
            'note' => 'catatan',
            'activity_date' => 'tanggal kegiatan',
            'deadline' => 'deadline',
            'manual_target_amount' => 'nominal target manual',
        ];

        $parts = [];
        $changes = [];

        foreach ($labels as $field => $label) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;

            if ($old === $new) {
                continue;
            }

            $changes[$field] = ['from' => $old, 'to' => $new];

            if ($field === 'note') {
                $parts[] = 'mengubah catatan target';
                continue;
            }

            $parts[] = sprintf(
                'mengubah %s dari %s menjadi %s',
                $label,
                $this->displayGoalValue($field, $old),
                $this->displayGoalValue($field, $new)
            );
        }

        if ($parts === []) {
            return null;
        }

        return $this->log($goal, $actor, 'goal.updated', 'goal', $goal->getKey(), implode('; ', $parts), $changes);
    }

    public function goalDeleted(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'goal.deleted', 'goal', $goal->getKey(), 'menghapus target ' . $goal->title);
    }

    public function goalRestored(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'goal.restored', 'goal', $goal->getKey(), 'memulihkan target ' . $goal->title);
    }

    public function goalArchived(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'goal.archived', 'goal', $goal->getKey(), 'mengarsipkan target ' . $goal->title);
    }

    public function goalUnarchived(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'goal.unarchived', 'goal', $goal->getKey(), 'mengaktifkan kembali target ' . $goal->title);
    }

    /**
     * @param  array{name: string, estimated: ?int, actual: ?int, shares: array<int, int>}  $snapshot
     */
    public function itemAdded(SavingsGoal $goal, User $actor, SavingsItem $item, array $snapshot): SavingsActivityLog
    {
        $amount = $snapshot['estimated'] !== null && $snapshot['estimated'] > 0
            ? Money::format($snapshot['estimated'])
            : 'belum ada perkiraan';

        return $this->log(
            $goal,
            $actor,
            'item.created',
            'item',
            $item->getKey(),
            sprintf('menambah keperluan %s (%s)', $snapshot['name'], $amount),
            ['after' => $snapshot]
        );
    }

    /**
     * @param  array{name: string, estimated: ?int, actual: ?int, shares: array<int, int>}  $before
     * @param  array{name: string, estimated: ?int, actual: ?int, shares: array<int, int>}  $after
     */
    public function itemUpdated(SavingsGoal $goal, User $actor, SavingsItem $item, array $before, array $after): ?SavingsActivityLog
    {
        $parts = [];
        $changes = [];
        $name = $after['name'];

        if ($before['name'] !== $after['name']) {
            $parts[] = sprintf('mengubah nama keperluan %s menjadi %s', $before['name'], $after['name']);
            $changes['name'] = ['from' => $before['name'], 'to' => $after['name']];
        }

        if ($before['estimated'] !== $after['estimated']) {
            $parts[] = sprintf(
                'mengubah perkiraan %s dari %s menjadi %s',
                $name,
                $this->displayMoney($before['estimated']),
                $this->displayMoney($after['estimated'])
            );
            $changes['estimated'] = ['from' => $before['estimated'], 'to' => $after['estimated']];
        }

        if ($before['actual'] !== $after['actual']) {
            $parts[] = sprintf(
                'mengubah biaya aktual %s dari %s menjadi %s',
                $name,
                $this->displayMoney($before['actual'], 'belum diisi'),
                $this->displayMoney($after['actual'], 'belum diisi')
            );
            $changes['actual'] = ['from' => $before['actual'], 'to' => $after['actual']];
        }

        if ($before['shares'] !== $after['shares']) {
            $parts[] = sprintf(
                'mengubah penanggung %s dari %s menjadi %s',
                $name,
                $this->shareLabel($before['shares']),
                $this->shareLabel($after['shares'])
            );
            $changes['shares'] = ['from' => $before['shares'], 'to' => $after['shares']];
        }

        if ($parts === []) {
            return null;
        }

        return $this->log($goal, $actor, 'item.updated', 'item', $item->getKey(), implode('; ', $parts), $changes);
    }

    public function itemDeleted(SavingsGoal $goal, User $actor, SavingsItem $item): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'item.deleted', 'item', $item->getKey(), 'menghapus keperluan ' . $item->name);
    }

    public function itemRestored(SavingsGoal $goal, User $actor, SavingsItem $item): SavingsActivityLog
    {
        return $this->log($goal, $actor, 'item.restored', 'item', $item->getKey(), 'memulihkan keperluan ' . $item->name);
    }

    /**
     * @param  array<int, int>  $shares  [userId => percent]
     */
    public function shareLabel(array $shares): string
    {
        if ($shares === []) {
            return 'belum ada penanggung';
        }

        ksort($shares);
        $names = $this->workspace->names();

        if (count($shares) === 1) {
            $userId = (int) array_key_first($shares);

            return $names[$userId] ?? 'pengguna';
        }

        $percents = array_values($shares);
        if ($percents === [50, 50]) {
            return 'Berdua 50:50';
        }

        $parts = [];
        foreach ($shares as $userId => $percent) {
            $parts[] = ($names[(int) $userId] ?? 'pengguna') . ' ' . $percent . '%';
        }

        return implode(' · ', $parts);
    }

    private function displayMoney(?int $amount, string $empty = 'belum ada perkiraan'): string
    {
        return $amount === null ? $empty : Money::format($amount);
    }

    private function displayGoalValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return 'kosong';
        }

        return match ($field) {
            'manual_target_amount' => Money::format((int) $value),
            'category' => SavingsGoal::CATEGORIES[$value] ?? (string) $value,
            default => (string) $value,
        };
    }
}
