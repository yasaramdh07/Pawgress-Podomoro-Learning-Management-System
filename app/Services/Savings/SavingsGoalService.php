<?php

namespace App\Services\Savings;

use App\Exceptions\SavingsVersionConflictException;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\SavingsItemShare;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SavingsGoalService
{
    public function __construct(
        private readonly SavingsCalculator $calculator,
        private readonly SavingsWorkspace $workspace,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Daftar target sesuai filter status beserta ringkasan kalkulator per target.
     *
     * @return array<int, array{goal: SavingsGoal, summary: array<string, mixed>, warnings: array<int, string>, is_overdue: bool}>
     */
    public function listGoals(User $viewer, string $statusFilter = SavingsGoal::STATUS_ACTIVE): array
    {
        $resolvedStatus = array_key_exists($statusFilter, SavingsGoal::STATUSES)
            ? $statusFilter
            : SavingsGoal::STATUS_ACTIVE;

        $goals = SavingsGoal::query()
            ->where('status', $resolvedStatus)
            ->with(['items.shares', 'contributions'])
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('deadline')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $userIds = $this->workspace->userIds();
        $today = jkt_today();

        return $goals->map(function (SavingsGoal $goal) use ($userIds, $today): array {
            $summary = $this->summarizeModel($goal, $userIds, $today);
            $warnings = $this->calculator->goalWarnings($goal->activity_date, $goal->deadline, $today);
            $isOverdue = $goal->status === SavingsGoal::STATUS_ACTIVE
                && $summary['days_left'] !== null
                && $summary['days_left'] < 0
                && ! $summary['achieved'];

            return [
                'goal' => $goal,
                'summary' => $summary,
                'warnings' => $warnings,
                'is_overdue' => $isOverdue,
            ];
        })->all();
    }

    /**
     * Data lengkap untuk halaman detail atau form ubah target.
     *
     * @return array<string, mixed>
     */
    public function buildGoalViewData(SavingsGoal $goal, User $viewer): array
    {
        $goal->loadMissing(['creator', 'items.shares', 'contributions.contributor', 'contributions.recorder']);

        $userIds = $this->workspace->userIds();
        $partner = $this->workspace->partnerOf($viewer);
        $names = $this->workspace->names();
        $today = jkt_today();
        $summary = $this->summarizeModel($goal, $userIds, $today);
        $warnings = $this->calculator->goalWarnings($goal->activity_date, $goal->deadline, $today);

        $isOverdue = $goal->status === SavingsGoal::STATUS_ACTIVE
            && $summary['days_left'] !== null
            && $summary['days_left'] < 0
            && ! $summary['achieved'];

        $itemsById = $goal->items->keyBy('id');
        $enrichedItems = array_map(function (array $breakdown) use ($itemsById): array {
            /** @var SavingsItem|null $model */
            $model = $breakdown['id'] !== null ? $itemsById->get($breakdown['id']) : null;
            $breakdown['lock_version'] = $model ? (int) $model->lock_version : 0;
            $breakdown['share_label'] = $this->logger->shareLabel($breakdown['shares']);

            return $breakdown;
        }, $summary['items']);

        $summary['items'] = $enrichedItems;

        return [
            'goal' => $goal,
            'summary' => $summary,
            'warnings' => $warnings,
            'isOverdue' => $isOverdue,
            'me' => $viewer,
            'partner' => $partner,
            'names' => $names,
            'userIds' => $userIds,
        ];
    }

    /**
     * @param  array<string, mixed>  $goalData
     * @param  array<int, array<string, mixed>>  $itemsData
     */
    public function createGoal(User $actor, array $goalData, array $itemsData = []): SavingsGoal
    {
        return DB::transaction(function () use ($actor, $goalData, $itemsData): SavingsGoal {
            $goal = SavingsGoal::query()->create([
                'created_by' => $actor->getKey(),
                'title' => trim((string) $goalData['title']),
                'category' => (string) ($goalData['category'] ?? SavingsGoal::CATEGORY_OTHER),
                'note' => $this->nullableText($goalData['note'] ?? null),
                'activity_date' => $this->nullableDate($goalData['activity_date'] ?? null),
                'deadline' => $this->nullableDate($goalData['deadline'] ?? null),
                'manual_target_amount' => $goalData['manual_target_amount'] ?? null,
                'status' => SavingsGoal::STATUS_ACTIVE,
                'lock_version' => 0,
            ]);

            $this->logger->goalCreated($goal, $actor);

            foreach ($itemsData as $itemPayload) {
                $this->createItemRecord($goal, $actor, $itemPayload);
            }

            return $goal->fresh(['items.shares']);
        });
    }

    /**
     * @param  array<string, mixed>  $goalData
     * @param  array<int, array<string, mixed>>|null  $itemsData
     *
     * @throws SavingsVersionConflictException
     */
    public function updateGoal(SavingsGoal $goal, User $actor, array $goalData, ?array $itemsData = null): SavingsGoal
    {
        DB::transaction(function () use ($goal, $actor, $goalData, $itemsData): void {
            $before = $this->goalSnapshot($goal);
            $expectedVersion = array_key_exists('lock_version', $goalData)
                ? (int) $goalData['lock_version']
                : (int) $goal->lock_version;

            $afterPayload = [
                'title' => trim((string) $goalData['title']),
                'category' => (string) ($goalData['category'] ?? $goal->category),
                'note' => $this->nullableText($goalData['note'] ?? null),
                'activity_date' => $this->nullableDate($goalData['activity_date'] ?? null),
                'deadline' => $this->nullableDate($goalData['deadline'] ?? null),
                'manual_target_amount' => $goalData['manual_target_amount'] ?? null,
            ];

            $affected = SavingsGoal::query()
                ->whereKey($goal->getKey())
                ->where('lock_version', $expectedVersion)
                ->update($afterPayload + [
                    'lock_version' => DB::raw('lock_version + 1'),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                throw new SavingsVersionConflictException();
            }

            $freshGoal = $goal->fresh();
            $this->logger->goalUpdated($freshGoal, $actor, $before, $this->goalSnapshot($freshGoal));

            if ($itemsData !== null) {
                $this->syncRepeaterItems($freshGoal, $actor, $itemsData);
            }
        });

        return $goal->fresh(['items.shares']);
    }

    public function deleteGoal(SavingsGoal $goal, User $actor): void
    {
        DB::transaction(function () use ($goal, $actor): void {
            $goal->delete();
            $this->logger->goalDeleted($goal, $actor);
        });
    }

    public function restoreGoal(SavingsGoal $goal, User $actor): SavingsGoal
    {
        DB::transaction(function () use ($goal, $actor): void {
            if ($goal->trashed()) {
                $goal->restore();
                $this->logger->goalRestored($goal, $actor);
            }
        });

        return $goal->fresh(['items.shares']);
    }

    public function archiveGoal(SavingsGoal $goal, User $actor): SavingsGoal
    {
        DB::transaction(function () use ($goal, $actor): void {
            if ($goal->status !== SavingsGoal::STATUS_ARCHIVED) {
                $goal->update([
                    'status' => SavingsGoal::STATUS_ARCHIVED,
                    'lock_version' => (int) $goal->lock_version + 1,
                ]);
                $this->logger->goalArchived($goal, $actor);
            }
        });

        return $goal->fresh();
    }

    public function unarchiveGoal(SavingsGoal $goal, User $actor): SavingsGoal
    {
        DB::transaction(function () use ($goal, $actor): void {
            if ($goal->status === SavingsGoal::STATUS_ARCHIVED) {
                $goal->loadMissing(['items.shares', 'contributions']);
                $summary = $this->summarizeModel($goal, $this->workspace->userIds(), jkt_today());
                $nextStatus = $summary['achieved'] ? SavingsGoal::STATUS_ACHIEVED : SavingsGoal::STATUS_ACTIVE;

                $goal->update([
                    'status' => $nextStatus,
                    'achieved_at' => $nextStatus === SavingsGoal::STATUS_ACHIEVED ? ($goal->achieved_at ?? now()) : null,
                    'lock_version' => (int) $goal->lock_version + 1,
                ]);
                $this->logger->goalUnarchived($goal, $actor);
            }
        });

        return $goal->fresh();
    }

    /**
     * @param  array<string, mixed>  $itemData
     */
    public function storeItem(SavingsGoal $goal, User $actor, array $itemData): SavingsItem
    {
        return DB::transaction(fn (): SavingsItem => $this->createItemRecord($goal, $actor, $itemData));
    }

    /**
     * @param  array<string, mixed>  $itemData
     *
     * @throws SavingsVersionConflictException
     */
    public function updateItem(SavingsItem $item, User $actor, array $itemData): SavingsItem
    {
        DB::transaction(function () use ($item, $actor, $itemData): void {
            $item->loadMissing(['shares', 'goal']);
            $before = $this->itemSnapshot($item);

            $expectedVersion = array_key_exists('lock_version', $itemData)
                ? (int) $itemData['lock_version']
                : (int) $item->lock_version;

            $name = trim((string) $itemData['name']);
            $estimated = $this->normalizeOptionalAmount($itemData['estimated_amount'] ?? null);
            $actual = $this->normalizeOptionalAmount($itemData['actual_amount'] ?? null);
            $shares = $this->normalizeNonZeroShares($itemData['shares'] ?? []);

            $affected = SavingsItem::query()
                ->whereKey($item->getKey())
                ->where('lock_version', $expectedVersion)
                ->update([
                    'name' => $name,
                    'estimated_amount' => $estimated,
                    'actual_amount' => $actual,
                    'lock_version' => DB::raw('lock_version + 1'),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                throw new SavingsVersionConflictException();
            }

            $this->replaceShares($item->getKey(), $shares);

            $after = [
                'name' => $name,
                'estimated' => $estimated,
                'actual' => $actual,
                'shares' => $shares,
            ];

            $this->logger->itemUpdated($item->goal, $actor, $item->fresh(['shares']), $before, $after);
        });

        return $item->fresh(['shares']);
    }

    public function deleteItem(SavingsItem $item, User $actor): void
    {
        DB::transaction(function () use ($item, $actor): void {
            $item->loadMissing('goal');
            $item->delete();
            $this->logger->itemDeleted($item->goal, $actor, $item);
        });
    }

    public function restoreItem(SavingsItem $item, User $actor): SavingsItem
    {
        DB::transaction(function () use ($item, $actor): void {
            $item->loadMissing('goal');
            if ($item->trashed()) {
                $item->restore();
                $this->logger->itemRestored($item->goal, $actor, $item);
            }
        });

        return $item->fresh(['shares']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsData
     */
    private function syncRepeaterItems(SavingsGoal $goal, User $actor, array $itemsData): void
    {
        $existing = $goal->items()->with('shares')->get()->keyBy('id');
        $keptIds = [];

        foreach ($itemsData as $payload) {
            $itemId = isset($payload['id']) && $payload['id'] !== '' ? (int) $payload['id'] : null;

            if ($itemId !== null && $existing->has($itemId)) {
                /** @var SavingsItem $existingItem */
                $existingItem = $existing->get($itemId);
                $this->updateItem($existingItem, $actor, $payload);
                $keptIds[] = $itemId;
            } else {
                $created = $this->createItemRecord($goal, $actor, $payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        foreach ($existing as $id => $existingItem) {
            if (! in_array((int) $id, $keptIds, true)) {
                $existingItem->delete();
                $this->logger->itemDeleted($goal, $actor, $existingItem);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $itemData
     */
    private function createItemRecord(SavingsGoal $goal, User $actor, array $itemData): SavingsItem
    {
        $name = trim((string) $itemData['name']);
        $estimated = $this->normalizeOptionalAmount($itemData['estimated_amount'] ?? null);
        $actual = $this->normalizeOptionalAmount($itemData['actual_amount'] ?? null);
        $shares = $this->normalizeNonZeroShares($itemData['shares'] ?? []);

        $item = SavingsItem::query()->create([
            'goal_id' => $goal->getKey(),
            'name' => $name,
            'estimated_amount' => $estimated,
            'actual_amount' => $actual,
            'lock_version' => 0,
        ]);

        $this->replaceShares($item->getKey(), $shares);

        $snapshot = [
            'name' => $name,
            'estimated' => $estimated,
            'actual' => $actual,
            'shares' => $shares,
        ];

        $this->logger->itemAdded($goal, $actor, $item, $snapshot);

        return $item->load('shares');
    }

    /**
     * @param  array<int, int>  $shares
     */
    private function replaceShares(int $itemId, array $shares): void
    {
        SavingsItemShare::query()->where('item_id', $itemId)->delete();

        $rows = [];
        foreach ($shares as $userId => $percent) {
            if ($percent > 0) {
                $rows[] = [
                    'item_id' => $itemId,
                    'user_id' => (int) $userId,
                    'percent' => (int) $percent,
                ];
            }
        }

        if ($rows !== []) {
            SavingsItemShare::query()->insert($rows);
        }
    }

    /**
     * @param  array<int|string, mixed>  $shares
     * @return array<int, int>
     */
    private function normalizeNonZeroShares(array $shares): array
    {
        $clean = [];
        foreach ($shares as $userId => $percent) {
            $pct = (int) $percent;
            if ($pct > 0) {
                $clean[(int) $userId] = $pct;
            }
        }
        ksort($clean);

        return $clean;
    }

    private function normalizeOptionalAmount(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $intVal = (int) $value;

        return $intVal > 0 ? $intVal : null;
    }

    private function nullableText(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }

    private function nullableDate(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<string, mixed>
     */
    private function summarizeModel(SavingsGoal $goal, array $userIds, mixed $today): array
    {
        $itemsArray = $goal->items->map(fn (SavingsItem $item): array => [
            'id' => (int) $item->getKey(),
            'name' => $item->name,
            'estimated' => $item->estimated_amount,
            'actual' => $item->actual_amount,
            'shares' => $item->sharesMap(),
        ])->all();

        $contributionsArray = $goal->contributions->map(fn (SavingsContribution $c): array => [
            'user_id' => (int) $c->user_id,
            'amount' => (int) $c->amount,
        ])->all();

        return $this->calculator->summarize(
            $itemsArray,
            $goal->manual_target_amount,
            $userIds,
            $contributionsArray,
            $goal->deadline,
            $today
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function goalSnapshot(SavingsGoal $goal): array
    {
        return [
            'title' => $goal->title,
            'category' => $goal->category,
            'note' => $goal->note,
            'activity_date' => $goal->activity_date?->format('Y-m-d'),
            'deadline' => $goal->deadline?->format('Y-m-d'),
            'manual_target_amount' => $goal->manual_target_amount,
        ];
    }

    /**
     * @return array{name: string, estimated: ?int, actual: ?int, shares: array<int, int>}
     */
    private function itemSnapshot(SavingsItem $item): array
    {
        return [
            'name' => $item->name,
            'estimated' => $item->estimated_amount,
            'actual' => $item->actual_amount,
            'shares' => $this->normalizeNonZeroShares($item->sharesMap()),
        ];
    }
}
