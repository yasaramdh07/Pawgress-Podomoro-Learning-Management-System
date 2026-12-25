<?php

namespace App\Http\Controllers;

use App\Exceptions\SavingsVersionConflictException;
use App\Http\Requests\Savings\SaveSavingsContributionRequest;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Services\Savings\SavingsGoalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SavingsContributionController extends Controller
{
    public function __construct(
        private readonly SavingsGoalService $goalService,
    ) {}

    public function store(SaveSavingsContributionRequest $request, SavingsGoal $goal): RedirectResponse
    {
        Gate::authorize('create', SavingsContribution::class);

        $result = $this->goalService->storeContribution($goal, $request->user(), $request->parsedPayload());

        $redirect = redirect()
            ->route('savings.show', ['goal' => $goal, 'tab' => 'contributions'])
            ->with('status', 'Setoran dicatat.');

        if ($result['milestone'] !== null) {
            $redirect->with('savings_milestone', $result['milestone']);
        }

        return $redirect;
    }

    public function update(
        SaveSavingsContributionRequest $request,
        SavingsGoal $goal,
        SavingsContribution $contribution,
    ): RedirectResponse|Response|JsonResponse {
        Gate::authorize('update', $contribution);

        if ((int) $contribution->goal_id !== (int) $goal->getKey()) {
            abort(404);
        }

        try {
            $this->goalService->updateContribution($contribution, $request->user(), $request->parsedPayload());
        } catch (SavingsVersionConflictException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            $fresh = $goal->fresh(['items.shares', 'contributions']);

            return response()->view('pages.savings.show', $this->goalService->buildGoalViewData($fresh, $request->user()) + [
                'versionConflict' => true,
                'conflictMessage' => $e->getMessage(),
                'activeTab' => 'contributions',
            ], 409);
        }

        return redirect()
            ->route('savings.show', ['goal' => $goal, 'tab' => 'contributions'])
            ->with('status', 'Setoran diperbarui.');
    }

    public function destroy(
        Request $request,
        SavingsGoal $goal,
        SavingsContribution $contribution,
    ): RedirectResponse {
        Gate::authorize('delete', $contribution);

        if ((int) $contribution->goal_id !== (int) $goal->getKey()) {
            abort(404);
        }

        $contributionId = $contribution->getKey();
        $this->goalService->deleteContribution($contribution, $request->user());

        return redirect()
            ->route('savings.show', ['goal' => $goal, 'tab' => 'contributions'])
            ->with('status', 'Setoran dihapus.')
            ->with('undo_url', route('savings.contributions.restore', [$goal->getKey(), $contributionId]));
    }

    public function restore(Request $request, SavingsGoal $goal, int $contributionId): RedirectResponse
    {
        $contribution = SavingsContribution::onlyTrashed()
            ->where('goal_id', $goal->getKey())
            ->findOrFail($contributionId);

        Gate::authorize('restore', $contribution);

        $this->goalService->restoreContribution($contribution, $request->user());

        $tab = in_array((string) $request->input('tab'), ['items', 'contributions', 'history'], true)
            ? (string) $request->input('tab')
            : 'contributions';

        return redirect()
            ->route('savings.show', ['goal' => $goal, 'tab' => $tab])
            ->with('status', 'Setoran dipulihkan.');
    }
}
