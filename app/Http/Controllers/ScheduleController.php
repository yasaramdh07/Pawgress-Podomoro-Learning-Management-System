<?php

namespace App\Http\Controllers;

use App\Http\Requests\Schedule\StoreScheduleRequest;
use App\Http\Requests\Schedule\UpdateScheduleRequest;
use App\Models\Schedule;
use App\Services\AgendaBuilder;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(
        Request $request,
        ScheduleService $scheduleService,
        AgendaBuilder $agendaBuilder
    ): View {
        Gate::authorize('viewAny', Schedule::class);

        $tab = (string) $request->query('tab', 'routine');
        if (! in_array($tab, ['routine', 'agenda'], true)) {
            $tab = 'routine';
        }

        $days = (int) $request->query('days', 7);
        if (! in_array($days, [3, 7], true)) {
            $days = 7;
        }

        $includePartner = $request->boolean('partner');
        $user = $request->user();

        return view('pages.schedules.index', [
            'tab' => $tab,
            'days' => $days,
            'includePartner' => $includePartner,
            'routineGrid' => $scheduleService->weeklyGrid($user, $includePartner),
            'agendaDays' => $agendaBuilder->build($user, $days, $includePartner),
            'user' => $user,
        ]);
    }

    public function store(StoreScheduleRequest $request, ScheduleService $scheduleService): RedirectResponse
    {
        Gate::authorize('create', Schedule::class);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $scheduleService->create($request->user(), $data);

        return redirect()
            ->route('schedules.index', [
                'tab' => 'routine',
                'partner' => $request->boolean('partner') ? '1' : '0',
            ])
            ->with('status', 'Jadwal disimpan.');
    }

    public function edit(Schedule $schedule): View
    {
        Gate::authorize('update', $schedule);

        return view('pages.schedules.edit', [
            'schedule' => $schedule,
        ]);
    }

    public function update(
        UpdateScheduleRequest $request,
        Schedule $schedule,
        ScheduleService $scheduleService
    ): RedirectResponse {
        Gate::authorize('update', $schedule);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $scheduleService->update($schedule, $data);

        return redirect()
            ->route('schedules.index', ['tab' => 'routine'])
            ->with('status', 'Jadwal diperbarui.');
    }

    public function destroy(Schedule $schedule, ScheduleService $scheduleService): RedirectResponse
    {
        Gate::authorize('delete', $schedule);

        $scheduleService->delete($schedule);

        return redirect()
            ->route('schedules.index', ['tab' => 'routine'])
            ->with('status', 'Jadwal dihapus.');
    }
}
