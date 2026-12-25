<?php

namespace App\Services\Savings;

use App\Models\SavingsActivityLog;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\User;
use App\Support\Money;

/**
 * Menulis savings_activity_logs dengan ringkasan manusiawi yang menyebut nama pelaku
 * serta nominal sebelum/sesudah pada setiap perubahan nominal.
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
        return $this->log(
            $goal,
            $actor,
            'goal.created',
            'goal',
            $goal->getKey(),
            sprintf('%s membuat target %s', $actor->name, $goal->title)
        );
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

        return $this->log(
            $goal,
            $actor,
            'goal.updated',
            'goal',
            $goal->getKey(),
            $actor->name . ' ' . implode('; ', $parts),
            $changes
        );
    }

    public function goalDeleted(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'goal.deleted',
            'goal',
            $goal->getKey(),
            sprintf('%s menghapus target %s', $actor->name, $goal->title)
        );
    }

    public function goalRestored(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'goal.restored',
            'goal',
            $goal->getKey(),
            sprintf('%s memulihkan target %s', $actor->name, $goal->title)
        );
    }

    public function goalArchived(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'goal.archived',
            'goal',
            $goal->getKey(),
            sprintf('%s mengarsipkan target %s', $actor->name, $goal->title)
        );
    }

    public function goalUnarchived(SavingsGoal $goal, User $actor): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'goal.unarchived',
            'goal',
            $goal->getKey(),
            sprintf('%s mengaktifkan kembali target %s', $actor->name, $goal->title)
        );
    }

    public function goalAchieved(SavingsGoal $goal, User $actor, int $collected, int $target): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'goal.achieved',
            'goal',
            $goal->getKey(),
            sprintf(
                '%s membuat target otomatis tercapai (%s dari %s)',
                $actor->name,
                Money::format($collected),
                Money::format($target)
            ),
            ['status' => ['from' => SavingsGoal::STATUS_ACTIVE, 'to' => SavingsGoal::STATUS_ACHIEVED]]
        );
    }

    public function goalReactivated(SavingsGoal $goal, User $actor, int $collected, ?int $target): SavingsActivityLog
    {
        $detail = $target !== null && $target > 0
            ? sprintf(' (%s dari %s)', Money::format($collected), Money::format($target))
            : '';

        return $this->log(
            $goal,
            $actor,
            'goal.reactivated',
            'goal',
            $goal->getKey(),
            sprintf('%s mengubah status target otomatis kembali Aktif%s', $actor->name, $detail),
            ['status' => ['from' => SavingsGoal::STATUS_ACHIEVED, 'to' => SavingsGoal::STATUS_ACTIVE]]
        );
    }

    public function goalMilestone(SavingsGoal $goal, User $actor, int $milestone): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'goal.milestone',
            'goal',
            $goal->getKey(),
            sprintf('%s melewati ambang progres %d%% — Wah, sudah %d%%!', $actor->name, $milestone, $milestone),
            ['milestone' => $milestone]
        );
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
            sprintf('%s menambah keperluan %s (%s)', $actor->name, $snapshot['name'], $amount),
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

        return $this->log(
            $goal,
            $actor,
            'item.updated',
            'item',
            $item->getKey(),
            $actor->name . ' ' . implode('; ', $parts),
            $changes
        );
    }

    public function itemDeleted(SavingsGoal $goal, User $actor, SavingsItem $item): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'item.deleted',
            'item',
            $item->getKey(),
            sprintf('%s menghapus keperluan %s', $actor->name, $item->name)
        );
    }

    public function itemRestored(SavingsGoal $goal, User $actor, SavingsItem $item): SavingsActivityLog
    {
        return $this->log(
            $goal,
            $actor,
            'item.restored',
            'item',
            $item->getKey(),
            sprintf('%s memulihkan keperluan %s', $actor->name, $item->name)
        );
    }

    public function contributionCreated(
        SavingsGoal $goal,
        User $actor,
        SavingsContribution $contribution,
    ): SavingsActivityLog {
        $contributorName = $this->userName((int) $contribution->user_id);
        $amountFmt = Money::format((int) $contribution->amount);

        $summary = (int) $contribution->user_id === (int) $actor->getKey()
            ? sprintf('%s mencatat setoran %s', $actor->name, $amountFmt)
            : sprintf('%s mencatat setoran %s untuk %s', $actor->name, $amountFmt, $contributorName);

        return $this->log(
            $goal,
            $actor,
            'contribution.created',
            'contribution',
            $contribution->getKey(),
            $summary,
            [
                'after' => [
                    'user_id' => (int) $contribution->user_id,
                    'amount' => (int) $contribution->amount,
                    'contributed_on' => $contribution->contributed_on?->format('Y-m-d'),
                    'note' => $contribution->note,
                ],
            ]
        );
    }

    /**
     * @param  array{user_id: int, amount: int, contributed_on: ?string, note: ?string}  $before
     * @param  array{user_id: int, amount: int, contributed_on: ?string, note: ?string}  $after
     */
    public function contributionUpdated(
        SavingsGoal $goal,
        User $actor,
        SavingsContribution $contribution,
        array $before,
        array $after,
    ): ?SavingsActivityLog {
        $parts = [];
        $changes = [];

        if ($before['amount'] !== $after['amount']) {
            $parts[] = sprintf(
                'mengubah setoran dari %s menjadi %s',
                Money::format($before['amount']),
                Money::format($after['amount'])
            );
            $changes['amount'] = ['from' => $before['amount'], 'to' => $after['amount']];
        }

        if ($before['user_id'] !== $after['user_id']) {
            $parts[] = sprintf(
                'mengubah penyetor setoran dari %s menjadi %s',
                $this->userName($before['user_id']),
                $this->userName($after['user_id'])
            );
            $changes['user_id'] = ['from' => $before['user_id'], 'to' => $after['user_id']];
        }

        if ($before['contributed_on'] !== $after['contributed_on']) {
            $parts[] = sprintf(
                'mengubah tanggal setoran dari %s menjadi %s',
                $before['contributed_on'] ?? '-',
                $after['contributed_on'] ?? '-'
            );
            $changes['contributed_on'] = ['from' => $before['contributed_on'], 'to' => $after['contributed_on']];
        }

        if ($before['note'] !== $after['note']) {
            $parts[] = 'mengubah catatan setoran';
            $changes['note'] = ['from' => $before['note'], 'to' => $after['note']];
        }

        if ($parts === []) {
            return null;
        }

        return $this->log(
            $goal,
            $actor,
            'contribution.updated',
            'contribution',
            $contribution->getKey(),
            $actor->name . ' ' . implode('; ', $parts),
            $changes
        );
    }

    public function contributionDeleted(
        SavingsGoal $goal,
        User $actor,
        SavingsContribution $contribution,
    ): SavingsActivityLog {
        $contributorName = $this->userName((int) $contribution->user_id);

        return $this->log(
            $goal,
            $actor,
            'contribution.deleted',
            'contribution',
            $contribution->getKey(),
            sprintf(
                '%s menghapus setoran %s (%s)',
                $actor->name,
                Money::format((int) $contribution->amount),
                $contributorName
            )
        );
    }

    public function contributionRestored(
        SavingsGoal $goal,
        User $actor,
        SavingsContribution $contribution,
    ): SavingsActivityLog {
        $contributorName = $this->userName((int) $contribution->user_id);

        return $this->log(
            $goal,
            $actor,
            'contribution.restored',
            'contribution',
            $contribution->getKey(),
            sprintf(
                '%s memulihkan setoran %s (%s)',
                $actor->name,
                Money::format((int) $contribution->amount),
                $contributorName
            )
        );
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

    private function userName(int $userId): string
    {
        return $this->workspace->names()[$userId] ?? 'pengguna';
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
