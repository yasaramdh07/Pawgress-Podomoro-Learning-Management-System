<?php

namespace App\Http\Controllers;

use App\Exceptions\SavingsVersionConflictException;
use App\Http\Requests\Savings\SaveSavingsGoalRequest;
use App\Models\SavingsGoal;
use App\Services\Savings\SavingsGoalService;
use App\Services\Savings\SavingsWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SavingsController extends Controller
{
    public function __construct(
        private readonly SavingsGoalService $goalService,
        private readonly SavingsWorkspace $workspace,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SavingsGoal::class);

        $status = (string) $request->query('status', SavingsGoal::STATUS_ACTIVE);
        if (! array_key_exists($status, SavingsGoal::STATUSES)) {
            $status = SavingsGoal::STATUS_ACTIVE;
        }

        $entries = $this->goalService->listGoals($request->user(), $status);

        return view('pages.savings.index', [
            'entries' => $entries,
            'statusCounts' => $this->goalService->statusCounts(),
            'currentStatus' => $status,
            'me' => $request->user(),
            'partner' => $this->workspace->partnerOf($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', SavingsGoal::class);

        $viewer = $request->user();

        return view('pages.savings.form', [
            'goal' => null,
            'summary' => null,
            'warnings' => [],
            'me' => $viewer,
            'partner' => $this->workspace->partnerOf($viewer),
            'names' => $this->workspace->names(),
            'userIds' => $this->workspace->userIds(),
            'versionConflict' => false,
            'conflictMessage' => null,
        ]);
    }

    public function store(SaveSavingsGoalRequest $request): RedirectResponse
    {
        Gate::authorize('create', SavingsGoal::class);

        $payload = $request->parsedPayload();
        $goal = $this->goalService->createGoal($request->user(), $payload['goal'], $payload['items']);

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Target celengan disimpan.');
    }

    public function show(Request $request, SavingsGoal $goal): View
    {
        Gate::authorize('view', $goal);

        return view('pages.savings.show', $this->goalService->buildGoalViewData($goal, $request->user()));
    }

    public function edit(Request $request, SavingsGoal $goal): View
    {
        Gate::authorize('update', $goal);

        return view('pages.savings.form', $this->goalService->buildGoalViewData($goal, $request->user()) + [
            'versionConflict' => false,
            'conflictMessage' => null,
        ]);
    }

    public function update(
        SaveSavingsGoalRequest $request,
        SavingsGoal $goal,
    ): RedirectResponse|Response|JsonResponse {
        Gate::authorize('update', $goal);

        $payload = $request->parsedPayload();

        try {
            $updated = $this->goalService->updateGoal($goal, $request->user(), $payload['goal'], $payload['items']);
        } catch (SavingsVersionConflictException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            $fresh = $goal->fresh(['items.shares', 'contributions']);

            return response()->view('pages.savings.form', $this->goalService->buildGoalViewData($fresh, $request->user()) + [
                'versionConflict' => true,
                'conflictMessage' => $e->getMessage(),
            ], 409);
        }

        return redirect()
            ->route('savings.show', $updated)
            ->with('status', 'Target celengan diperbarui.');
    }

    public function destroy(Request $request, SavingsGoal $goal): RedirectResponse
    {
        Gate::authorize('delete', $goal);

        $goalId = $goal->getKey();
        $deleteLinkedAgenda = $request->has('delete_linked_event')
            ? $request->boolean('delete_linked_event')
            : true;

        $this->goalService->deleteGoal($goal, $request->user(), $deleteLinkedAgenda);

        return redirect()
            ->route('savings.index')
            ->with('status', 'Target dihapus.')
            ->with('undo_url', route('savings.restore', $goalId));
    }

    public function syncAgenda(Request $request, SavingsGoal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        if ($goal->activity_date === null) {
            return redirect()
                ->route('savings.show', $goal)
                ->with('status', 'Isi tanggal kegiatan terlebih dahulu.');
        }

        $this->goalService->syncGoalAgenda($goal, $request->user());

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Agenda berdua dibuat.');
    }

    public function restore(Request $request, int $goalId): RedirectResponse
    {
        $goal = SavingsGoal::onlyTrashed()->findOrFail($goalId);
        Gate::authorize('restore', $goal);

        $restored = $this->goalService->restoreGoal($goal, $request->user());

        return redirect()
            ->route('savings.show', $restored)
            ->with('status', 'Target dipulihkan.');
    }

    public function archive(Request $request, SavingsGoal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $this->goalService->archiveGoal($goal, $request->user());

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Target diarsipkan.');
    }

    public function unarchive(Request $request, SavingsGoal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $this->goalService->unarchiveGoal($goal, $request->user());

        return redirect()
            ->route('savings.show', $goal)
            ->with('status', 'Target diaktifkan kembali.');
    }
}
