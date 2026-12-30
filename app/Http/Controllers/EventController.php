<?php

namespace App\Http\Controllers;

use App\Exceptions\EventVersionConflictException;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Event;
use App\Services\AgendaBuilder;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function store(
        StoreEventRequest $request,
        EventService $eventService,
        AgendaBuilder $agendaBuilder
    ): RedirectResponse {
        Gate::authorize('create', Event::class);

        $data = $request->validated();
        $data['is_shared'] = $request->boolean('is_shared');
        $data['is_private'] = $data['is_shared'] ? false : $request->boolean('is_private');

        $event = $eventService->create($request->user(), $data);
        $conflicts = $agendaBuilder->findSharedEventConflicts($event, $request->user());
        $partner = $request->user()->partner();

        $status = $event->is_shared && $partner
            ? "Agenda berdua disimpan. {$partner->name} bisa melihatnya."
            : 'Agenda disimpan.';

        $rawDays = (string) $request->input('days', '7');
        if ($rawDays === 'all') {
            $daysParam = 'all';
        } else {
            $window = in_array((int) $rawDays, [3, 7], true) ? (int) $rawDays : 7;
            $todayStr = jkt_today()->toDateString();
            $maxStr = jkt_today()->copy()->addDays($window - 1)->toDateString();
            $eventDateStr = $event->date?->format('Y-m-d') ?? $todayStr;

            // Bila agenda yang baru disimpan berada di luar jendela 3/7 hari, arahkan ke tampilan "Semua" agar langsung terlihat
            $daysParam = ($eventDateStr < $todayStr || $eventDateStr > $maxStr) ? 'all' : $window;
        }

        $redirect = redirect()
            ->route('schedules.index', [
                'tab' => 'agenda',
                'days' => $daysParam,
                'partner' => $request->boolean('partner') ? '1' : '0',
            ])
            ->with('status', $status);

        if ($conflicts !== []) {
            $redirect->with('shared_conflicts', $conflicts);
        }

        return $redirect;
    }

    public function edit(Request $request, Event $event, AgendaBuilder $agendaBuilder): View
    {
        Gate::authorize('update', $event);
        $event->load(['user', 'updatedBy', 'savingsGoal']);

        return view('pages.events.edit', [
            'event' => $event,
            'canUnshare' => Gate::allows('unshare', $event),
            'partner' => $request->user()->partner(),
            'conflicts' => $agendaBuilder->findSharedEventConflicts($event, $request->user()),
            'versionConflict' => false,
            'conflictMessage' => null,
        ]);
    }

    public function update(
        UpdateEventRequest $request,
        Event $event,
        EventService $eventService,
        AgendaBuilder $agendaBuilder
    ): RedirectResponse|Response|JsonResponse {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $isShared = $request->has('is_shared')
            ? $request->boolean('is_shared')
            : (bool) $event->is_shared;

        if ($event->is_shared && ! $isShared) {
            Gate::authorize('unshare', $event);
        }

        $data['is_shared'] = $isShared;
        $data['is_private'] = $isShared ? false : $request->boolean('is_private');

        try {
            $updated = $eventService->update($event, $request->user(), $data);
        } catch (EventVersionConflictException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            $fresh = $event->fresh(['user', 'updatedBy', 'savingsGoal']);

            return response()->view('pages.events.edit', [
                'event' => $fresh,
                'canUnshare' => Gate::allows('unshare', $fresh),
                'partner' => $request->user()->partner(),
                'conflicts' => $agendaBuilder->findSharedEventConflicts($fresh, $request->user()),
                'versionConflict' => true,
                'conflictMessage' => $e->getMessage(),
            ], 409);
        }

        $conflicts = $agendaBuilder->findSharedEventConflicts($updated, $request->user());
        $redirect = redirect()
            ->route('schedules.index', ['tab' => 'agenda'])
            ->with('status', 'Agenda diperbarui.');

        if ($conflicts !== []) {
            $redirect->with('shared_conflicts', $conflicts);
        }

        return $redirect;
    }

    public function unshare(
        Request $request,
        Event $event,
        EventService $eventService,
        AgendaBuilder $agendaBuilder
    ): RedirectResponse|Response|JsonResponse {
        Gate::authorize('unshare', $event);

        $expectedVersion = $request->filled('lock_version')
            ? (int) $request->input('lock_version')
            : null;

        try {
            $eventService->unshare($event, $request->user(), $expectedVersion);
        } catch (EventVersionConflictException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 409);
            }

            $fresh = $event->fresh(['user', 'updatedBy', 'savingsGoal']);

            return response()->view('pages.events.edit', [
                'event' => $fresh,
                'canUnshare' => Gate::allows('unshare', $fresh),
                'partner' => $request->user()->partner(),
                'conflicts' => $agendaBuilder->findSharedEventConflicts($fresh, $request->user()),
                'versionConflict' => true,
                'conflictMessage' => $e->getMessage(),
            ], 409);
        }

        return redirect()
            ->route('schedules.index', ['tab' => 'agenda'])
            ->with('status', 'Agenda dijadikan pribadi lagi.');
    }

    public function destroy(Event $event, EventService $eventService): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $eventService->delete($event);

        return redirect()
            ->route('schedules.index', ['tab' => 'agenda'])
            ->with('status', 'Agenda dihapus.');
    }
}
