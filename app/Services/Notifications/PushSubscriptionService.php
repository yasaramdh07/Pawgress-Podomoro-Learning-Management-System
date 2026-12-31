<?php

namespace App\Services\Notifications;

use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PushSubscriptionService
{
    /**
     * Simpan atau perbarui langganan push perangkat berdasarkan endpoint_hash.
     * Menolak bila perangkat milik pengguna sudah mencapai batas maksimal (10).
     *
     * @param  array{
     *   endpoint: string,
     *   keys: array{p256dh: string, auth: string},
     *   content_encoding?: string|null
     * }  $validated
     */
    public function upsertForUser(User $user, array $validated, ?string $userAgent = null): PushSubscription
    {
        $endpoint = trim($validated['endpoint']);
        $endpointHash = PushSubscription::hashEndpoint($endpoint);
        $maxDevices = max(1, (int) config('pawgress.push.max_devices_per_user', 10));
        $encoding = in_array($validated['content_encoding'] ?? null, PushSubscription::ALLOWED_ENCODINGS, true)
            ? (string) $validated['content_encoding']
            : PushSubscription::ENCODING_AES128GCM;

        $cleanUa = $userAgent !== null && trim($userAgent) !== ''
            ? mb_substr(trim($userAgent), 0, 512)
            : null;
        $label = PushEndpointValidator::labelFromUserAgent($cleanUa);

        return DB::transaction(function () use ($user, $endpoint, $endpointHash, $validated, $encoding, $cleanUa, $label, $maxDevices): PushSubscription {
            NotificationSetting::forUser($user);

            $existing = PushSubscription::query()
                ->where('endpoint_hash', $endpointHash)
                ->lockForUpdate()
                ->first();

            $isNewDeviceForUser = $existing === null || (int) $existing->user_id !== (int) $user->id;

            if ($isNewDeviceForUser) {
                $currentCount = PushSubscription::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->count();

                if ($currentCount >= $maxDevices) {
                    throw new DomainException('Maksimal 10 perangkat. Hapus salah satu dulu.');
                }
            }

            if ($existing !== null) {
                $existing->forceFill([
                    'user_id' => $user->id,
                    'endpoint' => $endpoint,
                    'p256dh' => trim($validated['keys']['p256dh']),
                    'auth' => trim($validated['keys']['auth']),
                    'content_encoding' => $encoding,
                    'user_agent' => $cleanUa,
                    'label' => $label,
                    'last_used_at' => now(),
                    'failed_count' => 0,
                ])->save();

                return $existing;
            }

            return PushSubscription::query()->create([
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'endpoint_hash' => $endpointHash,
                'p256dh' => trim($validated['keys']['p256dh']),
                'auth' => trim($validated['keys']['auth']),
                'content_encoding' => $encoding,
                'user_agent' => $cleanUa,
                'label' => $label,
                'last_used_at' => now(),
                'failed_count' => 0,
            ]);
        });
    }

    public function delete(PushSubscription $subscription): void
    {
        $subscription->delete();
    }
}
