<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function store(StoreEventRequest $request, EventService $eventService): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $eventService->create($request->user(), $data);

        return redirect()
            ->route('schedules.index', [
                'tab' => 'agenda',
                'days' => (int) $request->input('days', 7),
                'partner' => $request->boolean('partner') ? '1' : '0',
            ])
            ->with('status', 'Agenda disimpan.');
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('pages.events.edit', [
            'event' => $event,
        ]);
    }

    public function update(
        UpdateEventRequest $request,
        Event $event,
        EventService $eventService
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $eventService->update($event, $data);

        return redirect()
            ->route('schedules.index', ['tab' => 'agenda'])
            ->with('status', 'Agenda diperbarui.');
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
