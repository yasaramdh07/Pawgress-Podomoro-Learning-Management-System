<?php

namespace App\Services\Notifications;

use App\Models\PushSubscription;

interface PushTransport
{
    /**
     * Kirim satu notifikasi terenkripsi ke satu langganan perangkat.
     *
     * @param  array{TTL?: int, urgency?: string}  $options
     */
    public function send(PushSubscription $subscription, NotificationPayload $payload, array $options = []): PushResult;
}
