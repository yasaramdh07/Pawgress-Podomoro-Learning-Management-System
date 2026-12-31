<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notifications\StorePushSubscriptionRequest;
use App\Http\Requests\Notifications\TestPushRequest;
use App\Models\PushSubscription;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Notifications\PushSubscriptionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PushSubscriptionController extends Controller
{
    public function store(
        StorePushSubscriptionRequest $request,
        PushSubscriptionService $service,
    ): JsonResponse {
        Gate::authorize('create', PushSubscription::class);

        try {
            $subscription = $service->upsertForUser(
                user: $request->user(),
                validated: $request->validated(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'device_limit' => [$e->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'message' => 'Notifikasi aktif di perangkat ini.',
            'subscription' => [
                'id' => (int) $subscription->id,
                'endpoint_hash' => $subscription->endpoint_hash,
                'label' => $subscription->label,
                'delete_url' => route('push.subscriptions.destroy', $subscription),
            ],
        ], 201);
    }

    public function destroy(
        Request $request,
        PushSubscription $subscription,
        PushSubscriptionService $service,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('delete', $subscription);

        $service->delete($subscription);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Notifikasi di perangkat itu dihentikan.',
            ]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('status', 'Notifikasi di perangkat itu dihentikan.');
    }

    public function test(
        TestPushRequest $request,
        NotificationDispatcher $dispatcher,
    ): JsonResponse {
        $user = $request->user();
        $subscription = null;

        if ($request->filled('endpoint')) {
            $hash = PushSubscription::hashEndpoint((string) $request->input('endpoint'));
            $subscription = $user->pushSubscriptions()
                ->where('endpoint_hash', $hash)
                ->first();
        } elseif ($request->filled('subscription_id')) {
            $subscription = $user->pushSubscriptions()
                ->whereKey((int) $request->input('subscription_id'))
                ->first();
        }

        if ($subscription === null) {
            return response()->json([
                'message' => 'Notifikasi uji gagal dikirim. Coba aktifkan ulang di perangkat ini.',
            ], 404);
        }

        Gate::authorize('view', $subscription);

        $result = $dispatcher->sendTestToSubscription($user, $subscription);

        if (! $result->success) {
            return response()->json([
                'message' => 'Notifikasi uji gagal dikirim. Coba aktifkan ulang di perangkat ini.',
                'expired' => $result->expired,
            ], 422);
        }

        return response()->json([
            'message' => 'Notifikasi uji dikirim. Cek HP kamu.',
        ]);
    }
}
