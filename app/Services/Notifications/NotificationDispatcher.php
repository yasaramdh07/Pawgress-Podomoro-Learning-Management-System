<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Throwable;

class NotificationDispatcher
{
    public function __construct(
        private readonly PushTransport $transport,
    ) {}

    /**
     * Kirim notifikasi ke seluruh langganan perangkat pengguna dengan pemeriksaan:
     * 1. Pilihan jenis aktif (kecuali jenis "test")
     * 2. Jam tenang Asia/Jakarta (kecuali jenis "test")
     * 3. Kunci anti-dobel unik (user_id, type, dedupe_key) di notification_logs (kecuali jenis "test")
     *
     * Isi payload TIDAK PERNAH disimpan ke database atau log.
     *
     * @param  NotificationPayload|callable(bool): NotificationPayload  $payload
     * @return array{status: string, sent: int, expired: int, failed: int}
     */
    public function send(
        User $user,
        string $type,
        NotificationPayload|callable $payload,
        string $dedupeKey,
        ?CarbonInterface $now = null,
    ): array {
        $isTest = $type === NotificationLog::TYPE_TEST;
        $setting = NotificationSetting::forUser($user);

        if (! $isTest && $this->alreadyLogged($user->id, $type, $dedupeKey)) {
            return [
                'status' => 'duplicate',
                'sent' => 0,
                'expired' => 0,
                'failed' => 0,
            ];
        }

        if (! $isTest && ! $setting->isTypeEnabled($type)) {
            $created = $this->createLogSafely(
                userId: $user->id,
                type: $type,
                dedupeKey: $dedupeKey,
                status: NotificationLog::STATUS_SKIPPED_DISABLED,
            );

            return [
                'status' => $created ? NotificationLog::STATUS_SKIPPED_DISABLED : 'duplicate',
                'sent' => 0,
                'expired' => 0,
                'failed' => 0,
            ];
        }

        $referenceTime = $now ?? now();
        if (
            ! $isTest
            && QuietHours::isQuiet(
                time: $referenceTime,
                start: (string) $setting->quiet_start,
                end: (string) $setting->quiet_end,
                timezone: 'Asia/Jakarta',
                enabled: (bool) $setting->quiet_enabled,
            )
        ) {
            $created = $this->createLogSafely(
                userId: $user->id,
                type: $type,
                dedupeKey: $dedupeKey,
                status: NotificationLog::STATUS_SKIPPED_QUIET,
            );

            return [
                'status' => $created ? NotificationLog::STATUS_SKIPPED_QUIET : 'duplicate',
                'sent' => 0,
                'expired' => 0,
                'failed' => 0,
            ];
        }

        $effectiveDedupeKey = $isTest
            ? substr($dedupeKey, 0, 140) . ':' . Str::uuid()->toString()
            : $dedupeKey;

        $log = $this->createLogSafely(
            userId: $user->id,
            type: $type,
            dedupeKey: $effectiveDedupeKey,
            status: NotificationLog::STATUS_PENDING,
        );

        if ($log === null) {
            return [
                'status' => 'duplicate',
                'sent' => 0,
                'expired' => 0,
                'failed' => 0,
            ];
        }

        $resolvedPayload = is_callable($payload)
            ? $payload((bool) $setting->hide_preview)
            : $payload;

        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            $log->forceFill([
                'status' => NotificationLog::STATUS_FAILED,
                'error_code' => 'no_subscriptions',
            ])->save();

            return [
                'status' => NotificationLog::STATUS_FAILED,
                'sent' => 0,
                'expired' => 0,
                'failed' => 0,
            ];
        }

        $options = $this->optionsForType($type);
        $sentCount = 0;
        $expiredCount = 0;
        $failedCount = 0;
        $firstSuccessSubId = null;
        $lastErrorCode = null;

        foreach ($subscriptions as $subscription) {
            $result = $this->deliverToSubscription($subscription, $resolvedPayload, $options);

            if ($result->success) {
                $sentCount++;
                $firstSuccessSubId ??= $subscription->id;
            } elseif ($result->expired) {
                $expiredCount++;
                $lastErrorCode = $result->errorCode ?? 'http_410';
            } else {
                $failedCount++;
                $lastErrorCode = $result->errorCode ?? 'transport_error';
            }
        }

        if ($sentCount > 0) {
            $finalStatus = NotificationLog::STATUS_SENT;
            $finalSubId = $firstSuccessSubId;
            $finalError = null;
        } elseif ($expiredCount > 0 && $failedCount === 0) {
            $finalStatus = NotificationLog::STATUS_EXPIRED;
            $finalSubId = null;
            $finalError = $lastErrorCode;
        } else {
            $finalStatus = NotificationLog::STATUS_FAILED;
            $finalSubId = null;
            $finalError = $lastErrorCode ?? 'transport_error';
        }

        $log->forceFill([
            'subscription_id' => $finalSubId,
            'status' => $finalStatus,
            'error_code' => $finalError !== null ? substr($finalError, 0, 64) : null,
        ])->save();

        return [
            'status' => $finalStatus,
            'sent' => $sentCount,
            'expired' => $expiredCount,
            'failed' => $failedCount,
        ];
    }

    /**
     * Kirim notifikasi uji HANYA ke satu perangkat yang meminta (melewati jam tenang, pilihan jenis, dan anti-dobel).
     */
    public function sendTestToSubscription(User $user, PushSubscription $subscription): PushResult
    {
        $payload = NotificationTextBuilder::forTest();
        $options = $this->optionsForType(NotificationLog::TYPE_TEST);

        $result = $this->deliverToSubscription($subscription, $payload, $options);

        $finalStatus = $result->success
            ? NotificationLog::STATUS_SENT
            : ($result->expired ? NotificationLog::STATUS_EXPIRED : NotificationLog::STATUS_FAILED);

        $this->createLogSafely(
            userId: $user->id,
            type: NotificationLog::TYPE_TEST,
            dedupeKey: 'test:' . Str::uuid()->toString(),
            status: $finalStatus,
            subscriptionId: $result->success ? $subscription->id : null,
            errorCode: $result->success ? null : ($result->errorCode ?? 'transport_error'),
        );

        return $result;
    }

    /**
     * @param  array{TTL: int, urgency: string}  $options
     */
    private function deliverToSubscription(
        PushSubscription $subscription,
        NotificationPayload $payload,
        array $options,
    ): PushResult {
        try {
            $result = $this->transport->send($subscription, $payload, $options);
        } catch (Throwable) {
            $result = PushResult::failed(null, 'transport_exception');
        }

        if ($result->success) {
            $subscription->forceFill([
                'last_used_at' => now(),
                'failed_count' => 0,
            ])->save();

            return $result;
        }

        if ($result->expired) {
            $subscription->delete();

            return $result;
        }

        $subscription->increment('failed_count');

        return $result;
    }

    /**
     * @return array{TTL: int, urgency: string}
     */
    private function optionsForType(string $type): array
    {
        $ttl = (int) config("pawgress.push.ttl.{$type}", 3600);
        $urgency = (string) config("pawgress.push.urgency.{$type}", 'normal');

        return [
            'TTL' => max(0, $ttl),
            'urgency' => $urgency,
        ];
    }

    private function alreadyLogged(int $userId, string $type, string $dedupeKey): bool
    {
        return NotificationLog::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('dedupe_key', $dedupeKey)
            ->exists();
    }

    private function createLogSafely(
        int $userId,
        string $type,
        string $dedupeKey,
        string $status,
        ?int $subscriptionId = null,
        ?string $errorCode = null,
    ): ?NotificationLog {
        try {
            return NotificationLog::query()->create([
                'user_id' => $userId,
                'type' => $type,
                'dedupe_key' => $dedupeKey,
                'subscription_id' => $subscriptionId,
                'status' => $status,
                'error_code' => $errorCode !== null ? substr($errorCode, 0, 64) : null,
            ]);
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return null;
            }

            throw $e;
        }
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $message = strtolower($e->getMessage());

        return $sqlState === '23000'
            || $sqlState === '23505'
            || str_contains($message, 'unique constraint')
            || str_contains($message, 'duplicate entry');
    }
}
