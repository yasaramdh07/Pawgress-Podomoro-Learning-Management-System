<?php

namespace App\Http\Controllers;

use App\Exceptions\SavingsVersionConflictException;
use App\Http\Requests\Savings\SaveSavingsItemRequest;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Services\Savings\SavingsGoalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SavingsItemController extends Controller
{
    public function __construct(
        private readonly SavingsGoalService $goalService,
    ) {}

    public function store(SaveSavingsItemRequest $request, SavingsGoal $goal): RedirectResponse
    {
        Gate::authorize('create', SavingsItem::class);

        $this->goalService->storeItem($goal, $request->user(), $request->parsedPayload());

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Keperluan ditambahkan.');
    }

    public function update(
        SaveSavingsItemRequest $request,
        SavingsGoal $goal,
        SavingsItem $item,
    ): RedirectResponse|Response|JsonResponse {
        Gate::authorize('update', $item);

        if ((int) $item->goal_id !== (int) $goal->getKey()) {
            abort(404);
        }

        try {
            $this->goalService->updateItem($item, $request->user(), $request->parsedPayload());
        } catch (SavingsVersionConflictException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            $fresh = $goal->fresh(['items.shares', 'contributions']);

            return response()->view('pages.savings.show', $this->goalService->buildGoalViewData($fresh, $request->user()) + [
                'versionConflict' => true,
                'conflictMessage' => $e->getMessage(),
            ], 409);
        }

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Keperluan diperbarui.');
    }

    public function destroy(Request $request, SavingsGoal $goal, SavingsItem $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        if ((int) $item->goal_id !== (int) $goal->getKey()) {
            abort(404);
        }

        $itemId = $item->getKey();
        $this->goalService->deleteItem($item, $request->user());

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Keperluan dihapus.')
            ->with('undo_url', route('savings.items.restore', [$goal->getKey(), $itemId]));
    }

    public function restore(Request $request, SavingsGoal $goal, int $itemId): RedirectResponse
    {
        $item = SavingsItem::onlyTrashed()
            ->where('goal_id', $goal->getKey())
            ->findOrFail($itemId);

        Gate::authorize('restore', $item);

        $this->goalService->restoreItem($item, $request->user());

        $tab = (string) $request->input('tab', '');
        $params = in_array($tab, ['contributions', 'history'], true)
            ? ['goal' => $goal, 'tab' => $tab]
            : $goal;

        return redirect()
            ->route('savings.show', $params)
            ->with('status', 'Keperluan dipulihkan.');
    }
}
