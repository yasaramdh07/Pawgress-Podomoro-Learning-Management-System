<?php

namespace App\Services\Savings;

use App\Exceptions\SavingsVersionConflictException;
use App\Models\Event;
use App\Models\SavingsActivityLog;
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
        private readonly GoalAgendaSync $agendaSync,
    ) {}

    /**
     * Daftar target sesuai filter status beserta ringkasan kalkulator per target.
     *
     * @return array<int, array{goal: SavingsGoal, summary: array<string, mixed>, warnings: array<int, string>, is_overdue: bool, time_label: string, chart_total: array<string, mixed>}>
     */
    public function listGoals(User $viewer, string $statusFilter = SavingsGoal::STATUS_ACTIVE): array
    {
        $resolvedStatus = array_key_exists($statusFilter, SavingsGoal::STATUSES)
            ? $statusFilter
            : SavingsGoal::STATUS_ACTIVE;

        $query = SavingsGoal::query()
            ->where('status', $resolvedStatus)
            ->with(['items.shares', 'contributions']);

        if ($resolvedStatus === SavingsGoal::STATUS_ACHIEVED) {
            $query->orderByDesc('achieved_at')->orderByDesc('updated_at')->orderByDesc('id');
        } elseif ($resolvedStatus === SavingsGoal::STATUS_ARCHIVED) {
            $query->orderByDesc('updated_at')->orderByDesc('id');
        } else {
            $query
                ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('deadline')
                ->orderByDesc('updated_at')
                ->orderByDesc('id');
        }

        $goals = $query->get();

        $userIds = $this->workspace->userIds();
        $partner = $this->workspace->partnerOf($viewer);
        $names = $this->workspace->names();
        $today = jkt_today();

        return $goals->map(function (SavingsGoal $goal) use ($viewer, $partner, $names, $userIds, $today): array {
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
                'time_label' => $this->calculator->timeRemainingLabel(
                    $summary['target'],
                    $summary['collected'],
                    $goal->deadline,
                    $today
                ),
                'chart_total' => $this->calculator->chartTotal(
                    $summary,
                    (int) $viewer->getKey(),
                    $partner ? (int) $partner->getKey() : null,
                    $names
                ),
            ];
        })->all();
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        $raw = SavingsGoal::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts = [];
        foreach (array_keys(SavingsGoal::STATUSES) as $statusKey) {
            $counts[$statusKey] = (int) ($raw[$statusKey] ?? 0);
        }

        return $counts;
    }

    /**
     * Data kartu Celengan untuk Beranda (DashboardData).
     * Memilih target aktif dengan deadline terdekat, atau yang terakhir diubah bila tanpa deadline.
     *
     * @return array<string, mixed>|null
     */
    public function featuredGoalForDashboard(User $viewer): ?array
    {
        if (! $viewer->can('viewAny', SavingsGoal::class)) {
            return null;
        }

        $goal = SavingsGoal::query()
            ->where('status', SavingsGoal::STATUS_ACTIVE)
            ->with(['items.shares', 'contributions'])
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('deadline')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if (! $goal) {
            return [
                'has_active' => false,
                'index_url' => route('savings.index'),
                'create_url' => route('savings.create'),
            ];
        }

        $userIds = $this->workspace->userIds();
        $partner = $this->workspace->partnerOf($viewer);
        $names = $this->workspace->names();
        $today = jkt_today();

        $summary = $this->summarizeModel($goal, $userIds, $today);
        $isOverdue = $summary['days_left'] !== null && $summary['days_left'] < 0 && ! $summary['achieved'];

        return [
            'has_active' => true,
            'goal_id' => (int) $goal->getKey(),
            'title' => $goal->title,
            'category' => $goal->category,
            'category_label' => $goal->categoryLabel(),
            'category_icon' => $goal->categoryIcon(),
            'activity_date_label' => $goal->activity_date?->locale('id')->translatedFormat('j M Y'),
            'collected' => $summary['collected'],
            'target' => $summary['target'],
            'progress_percent' => $summary['progress_percent'],
            'excess' => $summary['excess'],
            'is_overdue' => $isOverdue,
            'time_label' => $this->calculator->timeRemainingLabel(
                $summary['target'],
                $summary['collected'],
                $goal->deadline,
                $today
            ),
            'chart_total' => $this->calculator->chartTotal(
                $summary,
                (int) $viewer->getKey(),
                $partner ? (int) $partner->getKey() : null,
                $names
            ),
            'url' => route('savings.show', $goal),
            'index_url' => route('savings.index'),
        ];
    }

    /**
     * Data lengkap untuk halaman detail atau form ubah target.
     *
     * @return array<string, mixed>
     */
    public function buildGoalViewData(SavingsGoal $goal, User $viewer): array
    {
        $goal->loadMissing(['creator', 'items.shares', 'linkedEvent']);

        $contributions = $goal->contributions()
            ->with(['contributor', 'recorder'])
            ->orderByDesc('contributed_on')
            ->orderByDesc('id')
            ->get();
        $goal->setRelation('contributions', $contributions);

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

        $contributionCounts = [];
        foreach ($userIds as $uid) {
            $contributionCounts[$uid] = 0;
        }
        foreach ($contributions as $contrib) {
            $uid = (int) $contrib->user_id;
            $contributionCounts[$uid] = ($contributionCounts[$uid] ?? 0) + 1;
        }

        $activityLogs = $this->buildActivityTimeline($goal);
        $wabulDialog = $this->resolveWabulDialog($goal, $summary, $isOverdue);
        $charts = $this->buildChartsForGoal($goal, (int) $viewer->getKey(), $userIds, $names, $today);

        return [
            'goal' => $goal,
            'summary' => $summary,
            'charts' => $charts,
            'warnings' => $warnings,
            'isOverdue' => $isOverdue,
            'wabulDialog' => $wabulDialog,
            'contributions' => $contributions,
            'contributionCounts' => $contributionCounts,
            'activityLogs' => $activityLogs,
            'linkedEvent' => $goal->linkedEvent,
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

            $this->agendaSync->sync($goal, $actor);

            return $goal->fresh(['items.shares', 'linkedEvent']);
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

            $this->syncAutomaticStatus($freshGoal->fresh(['items.shares', 'contributions']), $actor);
            $this->agendaSync->sync($freshGoal->fresh(), $actor);
        });

        return $goal->fresh(['items.shares', 'linkedEvent']);
    }

    public function deleteGoal(SavingsGoal $goal, User $actor, bool $deleteLinkedAgenda = true): void
    {
        DB::transaction(function () use ($goal, $actor, $deleteLinkedAgenda): void {
            $this->agendaSync->onGoalDeleted($goal, $deleteLinkedAgenda);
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
                $fresh = $goal->fresh(['items.shares', 'contributions']);
                $this->syncAutomaticStatus($fresh, $actor);
                $this->agendaSync->onGoalRestored($fresh, $actor);
            }
        });

        return $goal->fresh(['items.shares', 'linkedEvent']);
    }

    public function syncGoalAgenda(SavingsGoal $goal, User $actor): ?Event
    {
        return DB::transaction(fn (): ?Event => $this->agendaSync->sync($goal, $actor));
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
        return DB::transaction(function () use ($goal, $actor, $itemData): SavingsItem {
            $item = $this->createItemRecord($goal, $actor, $itemData);
            $this->syncAutomaticStatus($goal->fresh(['items.shares', 'contributions']), $actor);

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $itemData
     *
     * @throws SavingsVersionConflictException
     */
    public function updateItem(SavingsItem $item, User $actor, array $itemData): SavingsItem
    {
        DB::transaction(function () use ($item, $actor, $itemData): void {
            $this->updateItemRecord($item, $actor, $itemData);
            $this->syncAutomaticStatus($item->goal->fresh(['items.shares', 'contributions']), $actor);
        });

        return $item->fresh(['shares']);
    }

    public function deleteItem(SavingsItem $item, User $actor): void
    {
        DB::transaction(function () use ($item, $actor): void {
            $item->loadMissing('goal');
            $item->delete();
            $this->logger->itemDeleted($item->goal, $actor, $item);
            $this->syncAutomaticStatus($item->goal->fresh(['items.shares', 'contributions']), $actor);
        });
    }

    public function restoreItem(SavingsItem $item, User $actor): SavingsItem
    {
        DB::transaction(function () use ($item, $actor): void {
            $item->loadMissing('goal');
            if ($item->trashed()) {
                $item->restore();
                $this->logger->itemRestored($item->goal, $actor, $item);
                $this->syncAutomaticStatus($item->goal->fresh(['items.shares', 'contributions']), $actor);
            }
        });

        return $item->fresh(['shares']);
    }

    /**
     * Catat setoran baru, periksa milestone, dan evaluasi status otomatis.
     *
     * @param  array{user_id: int, amount: int, contributed_on: string, note?: ?string}  $data
     * @return array{contribution: SavingsContribution, milestone: ?int}
     */
    public function storeContribution(SavingsGoal $goal, User $actor, array $data): array
    {
        return DB::transaction(function () use ($goal, $actor, $data): array {
            $userIds = $this->workspace->userIds();
            $today = jkt_today();

            $goalForBefore = $goal->fresh(['items.shares', 'contributions']);
            $beforeSummary = $this->summarizeModel($goalForBefore, $userIds, $today);

            $contribution = SavingsContribution::query()->create([
                'goal_id' => $goal->getKey(),
                'user_id' => (int) $data['user_id'],
                'created_by' => $actor->getKey(),
                'amount' => (int) $data['amount'],
                'contributed_on' => (string) $data['contributed_on'],
                'note' => $this->nullableText($data['note'] ?? null),
                'lock_version' => 0,
            ]);

            $this->logger->contributionCreated($goal, $actor, $contribution);

            $freshGoal = $goal->fresh(['items.shares', 'contributions']);
            $afterSummary = $this->summarizeModel($freshGoal, $userIds, $today);

            $milestone = $this->calculator->highestCrossedMilestone(
                $beforeSummary['progress_percent'],
                $afterSummary['progress_percent']
            );

            if ($milestone !== null) {
                $this->logger->goalMilestone($freshGoal, $actor, $milestone);
            }

            $this->syncAutomaticStatus($freshGoal, $actor, $afterSummary);

            return [
                'contribution' => $contribution->fresh(['contributor', 'recorder']),
                'milestone' => $milestone,
            ];
        });
    }

    /**
     * @param  array{user_id: int, amount: int, contributed_on: string, note?: ?string, lock_version?: int}  $data
     *
     * @throws SavingsVersionConflictException
     */
    public function updateContribution(SavingsContribution $contribution, User $actor, array $data): SavingsContribution
    {
        DB::transaction(function () use ($contribution, $actor, $data): void {
            $contribution->loadMissing('goal');
            $before = $this->contributionSnapshot($contribution);

            $expectedVersion = array_key_exists('lock_version', $data)
                ? (int) $data['lock_version']
                : (int) $contribution->lock_version;

            $afterPayload = [
                'user_id' => (int) $data['user_id'],
                'amount' => (int) $data['amount'],
                'contributed_on' => (string) $data['contributed_on'],
                'note' => $this->nullableText($data['note'] ?? null),
            ];

            $affected = SavingsContribution::query()
                ->whereKey($contribution->getKey())
                ->where('lock_version', $expectedVersion)
                ->update($afterPayload + [
                    'lock_version' => DB::raw('lock_version + 1'),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                throw new SavingsVersionConflictException();
            }

            $freshContribution = $contribution->fresh();
            $this->logger->contributionUpdated(
                $contribution->goal,
                $actor,
                $freshContribution,
                $before,
                $this->contributionSnapshot($freshContribution)
            );

            $this->syncAutomaticStatus($contribution->goal->fresh(['items.shares', 'contributions']), $actor);
        });

        return $contribution->fresh(['contributor', 'recorder']);
    }

    public function deleteContribution(SavingsContribution $contribution, User $actor): void
    {
        DB::transaction(function () use ($contribution, $actor): void {
            $contribution->loadMissing('goal');
            $contribution->delete();
            $this->logger->contributionDeleted($contribution->goal, $actor, $contribution);
            $this->syncAutomaticStatus($contribution->goal->fresh(['items.shares', 'contributions']), $actor);
        });
    }

    public function restoreContribution(SavingsContribution $contribution, User $actor): SavingsContribution
    {
        DB::transaction(function () use ($contribution, $actor): void {
            $contribution->loadMissing('goal');
            if ($contribution->trashed()) {
                $contribution->restore();
                $this->logger->contributionRestored($contribution->goal, $actor, $contribution);
                $this->syncAutomaticStatus($contribution->goal->fresh(['items.shares', 'contributions']), $actor);
            }
        });

        return $contribution->fresh(['contributor', 'recorder']);
    }

    /**
     * Evaluasi status otomatis ('active' <-> 'achieved'). Status 'archived' tidak pernah diubah otomatis.
     *
     * @param  array<string, mixed>|null  $precomputedSummary
     */
    private function syncAutomaticStatus(SavingsGoal $goal, User $actor, ?array $precomputedSummary = null): void
    {
        if ($goal->status === SavingsGoal::STATUS_ARCHIVED) {
            return;
        }

        $summary = $precomputedSummary ?? $this->summarizeModel($goal, $this->workspace->userIds(), jkt_today());
        $shouldAchieve = (bool) $summary['achieved'];

        if ($shouldAchieve && $goal->status !== SavingsGoal::STATUS_ACHIEVED) {
            $goal->update([
                'status' => SavingsGoal::STATUS_ACHIEVED,
                'achieved_at' => now(),
            ]);
            $this->logger->goalAchieved($goal, $actor, (int) $summary['collected'], (int) $summary['target']);

            return;
        }

        if (! $shouldAchieve && $goal->status === SavingsGoal::STATUS_ACHIEVED) {
            $goal->update([
                'status' => SavingsGoal::STATUS_ACTIVE,
                'achieved_at' => null,
            ]);
            $this->logger->goalReactivated($goal, $actor, (int) $summary['collected'], $summary['target']);
        }
    }

    /**
     * @return array<int, array{log: SavingsActivityLog, restore_url: ?string, restore_label: ?string}>
     */
    private function buildActivityTimeline(SavingsGoal $goal): array
    {
        $logs = $goal->activityLogs()
            ->with('actor')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $trashedItemIds = array_fill_keys(
            SavingsItem::onlyTrashed()
                ->where('goal_id', $goal->getKey())
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            true
        );

        $trashedContributionIds = array_fill_keys(
            SavingsContribution::onlyTrashed()
                ->where('goal_id', $goal->getKey())
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            true
        );

        $linkedItems = [];
        $linkedContributions = [];

        return $logs->map(function (SavingsActivityLog $log) use (
            $goal,
            $trashedItemIds,
            $trashedContributionIds,
            &$linkedItems,
            &$linkedContributions,
        ): array {
            $restoreUrl = null;
            $restoreLabel = null;
            $subjectId = $log->subject_id !== null ? (int) $log->subject_id : null;

            if (
                $log->action === 'item.deleted'
                && $subjectId !== null
                && isset($trashedItemIds[$subjectId])
                && ! isset($linkedItems[$subjectId])
            ) {
                $linkedItems[$subjectId] = true;
                $restoreUrl = route('savings.items.restore', [$goal->getKey(), $subjectId]);
                $restoreLabel = 'Pulihkan keperluan';
            } elseif (
                $log->action === 'contribution.deleted'
                && $subjectId !== null
                && isset($trashedContributionIds[$subjectId])
                && ! isset($linkedContributions[$subjectId])
            ) {
                $linkedContributions[$subjectId] = true;
                $restoreUrl = route('savings.contributions.restore', [$goal->getKey(), $subjectId]);
                $restoreLabel = 'Pulihkan setoran';
            }

            return [
                'log' => $log,
                'restore_url' => $restoreUrl,
                'restore_label' => $restoreLabel,
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array{mood: string, text: string}
     */
    private function resolveWabulDialog(SavingsGoal $goal, array $summary, bool $isOverdue): array
    {
        if ($goal->status === SavingsGoal::STATUS_ACHIEVED || ! empty($summary['achieved'])) {
            return [
                'mood' => 'excited',
                'text' => 'Target tercapai! Selamat, kalian berdua.',
            ];
        }

        if ($isOverdue) {
            return [
                'mood' => 'focus',
                'text' => 'Deadline sudah lewat. Yuk kejar sisanya.',
            ];
        }

        return [
            'mood' => 'happy',
            'text' => 'Pelan-pelan juga sampai.',
        ];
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
                $this->updateItemRecord($existingItem, $actor, $payload);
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
     *
     * @throws SavingsVersionConflictException
     */
    private function updateItemRecord(SavingsItem $item, User $actor, array $itemData): void
    {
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
     * @param  array<int, int>  $userIds
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private function buildChartsForGoal(
        SavingsGoal $goal,
        int $viewerId,
        array $userIds,
        array $names,
        mixed $today,
    ): array {
        $itemsArray = $goal->items->map(fn (SavingsItem $item): array => [
            'id' => (int) $item->getKey(),
            'name' => $item->name,
            'estimated' => $item->estimated_amount,
            'actual' => $item->actual_amount,
            'shares' => $item->sharesMap(),
        ])->all();

        $contributionsArray = $goal->contributions->map(fn (SavingsContribution $c): array => [
            'id' => (int) $c->getKey(),
            'user_id' => (int) $c->user_id,
            'amount' => (int) $c->amount,
            'date' => $c->contributed_on?->format('Y-m-d'),
        ])->all();

        return $this->calculator->charts(
            $itemsArray,
            $goal->manual_target_amount,
            $userIds,
            $contributionsArray,
            $viewerId,
            $names,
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

    /**
     * @return array{user_id: int, amount: int, contributed_on: ?string, note: ?string}
     */
    private function contributionSnapshot(SavingsContribution $contribution): array
    {
        return [
            'user_id' => (int) $contribution->user_id,
            'amount' => (int) $contribution->amount,
            'contributed_on' => $contribution->contributed_on?->format('Y-m-d'),
            'note' => $contribution->note,
        ];
    }
}
