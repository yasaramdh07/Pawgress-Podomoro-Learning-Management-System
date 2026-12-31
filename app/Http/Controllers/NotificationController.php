<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notifications\UpdateNotificationSettingsRequest;
use App\Models\NotificationSetting;
use App\Services\Notifications\DueReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, DueReminderService $dueReminderService): View
    {
        $user = $request->user();
        $setting = NotificationSetting::forUser($user);
        Gate::authorize('view', $setting);

        $subscriptions = $user->pushSubscriptions()->get();

        $deviceMap = $subscriptions->map(fn ($sub) => [
            'id' => (int) $sub->id,
            'endpoint_hash' => $sub->endpoint_hash,
            'delete_url' => route('push.subscriptions.destroy', $sub),
        ])->values()->all();

        return view('pages.notifications.index', [
            'user' => $user,
            'setting' => $setting,
            'subscriptions' => $subscriptions,
            'deviceMap' => $deviceMap,
            'vapidPublicKey' => trim((string) config('pawgress.push.vapid.public_key', '')),
            'cronStatus' => $dueReminderService->lastRunStatus(),
        ]);
    }

    public function updateSettings(UpdateNotificationSettingsRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $setting = NotificationSetting::forUser($user);
        Gate::authorize('update', $setting);

        $setting->fill($request->validated())->save();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengaturan disimpan.',
                'settings' => [
                    'alert' => (bool) $setting->alert,
                    'message' => (bool) $setting->message,
                    'task_deadline' => (bool) $setting->task_deadline,
                    'timer' => (bool) $setting->timer,
                    'agenda' => (bool) $setting->agenda,
                    'deadline_evening' => (bool) $setting->deadline_evening,
                    'deadline_2h' => (bool) $setting->deadline_2h,
                    'deadline_morning' => (bool) $setting->deadline_morning,
                    'quiet_enabled' => (bool) $setting->quiet_enabled,
                    'quiet_start' => (string) $setting->quiet_start,
                    'quiet_end' => (string) $setting->quiet_end,
                    'hide_preview' => (bool) $setting->hide_preview,
                ],
            ]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('status', 'Pengaturan disimpan.');
    }
}
