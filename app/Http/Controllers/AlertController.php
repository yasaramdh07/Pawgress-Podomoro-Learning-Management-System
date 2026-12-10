<?php

namespace App\Http\Controllers;

use App\Http\Requests\Alert\ReplyAlertRequest;
use App\Http\Requests\Alert\StoreAlertRequest;
use App\Models\Message;
use App\Services\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(Request $request, AlertService $alertService): View
    {
        Gate::authorize('viewAny', Message::class);

        $tab = (string) $request->query('tab', 'received');
        if (! in_array($tab, ['received', 'sent'], true)) {
            $tab = 'received';
        }

        $user = $request->user();

        return view('pages.alerts.index', [
            'tab' => $tab,
            'alerts' => $alertService->historyFor($user, $tab),
            'partner' => $alertService->workspacePartner($user),
            'user' => $user,
        ]);
    }

    public function store(StoreAlertRequest $request, AlertService $alertService): RedirectResponse
    {
        Gate::authorize('create', Message::class);

        try {
            $alertService->send($request->user(), $request->validated());
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($exception->errors())->errorBag('alert');
        }

        $partner = $alertService->workspacePartner($request->user());
        $partnerName = $partner ? $partner->name : 'pasangan';

        return redirect()
            ->back(fallback: route('alerts.index', ['tab' => 'sent']))
            ->with('status', "Alert terkirim ke {$partnerName}.");
    }

    public function pending(Request $request, AlertService $alertService): JsonResponse
    {
        return response()->json([
            'alerts' => $alertService->claimPending($request->user()),
        ]);
    }

    public function reply(
        ReplyAlertRequest $request,
        Message $alert,
        AlertService $alertService
    ): JsonResponse|RedirectResponse {
        Gate::authorize('reply', $alert);

        $updated = $alertService->reply(
            $request->user(),
            $alert,
            (string) $request->validated('reply_code')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'reply_code' => $updated->reply_code,
                'reply_label' => $updated->replyLabel(),
            ]);
        }

        return redirect()
            ->back(fallback: route('alerts.index', ['tab' => 'received']))
            ->with('status', 'Balasan alert terkirim.');
    }
}
