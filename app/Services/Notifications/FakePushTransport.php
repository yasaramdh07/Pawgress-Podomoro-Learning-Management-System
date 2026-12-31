<?php

namespace App\Services\Notifications;

use App\Models\PushSubscription;
use RuntimeException;

class FakePushTransport implements PushTransport
{
    /**
     * @var array<int, array{
     *   subscription_id: int,
     *   user_id: int,
     *   endpoint: string,
     *   payload: NotificationPayload,
     *   options: array<string, mixed>
     * }>
     */
    public array $sent = [];

    private PushResult $defaultResult;

    /**
     * @var array<string, PushResult>
     */
    private array $endpointResults = [];

    private bool $shouldThrow = false;

    public function __construct(?PushResult $defaultResult = null)
    {
        $this->defaultResult = $defaultResult ?? PushResult::sent(201);
    }

    public function respondWith(PushResult $result): self
    {
        $this->defaultResult = $result;

        return $this;
    }

    public function respondForEndpoint(string $endpoint, PushResult $result): self
    {
        $this->endpointResults[$endpoint] = $result;

        return $this;
    }

    public function throwOnSend(bool $throw = true): self
    {
        $this->shouldThrow = $throw;

        return $this;
    }

    public function send(PushSubscription $subscription, NotificationPayload $payload, array $options = []): PushResult
    {
        if ($this->shouldThrow) {
            throw new RuntimeException('Simulated push transport exception.');
        }

        $this->sent[] = [
            'subscription_id' => (int) $subscription->id,
            'user_id' => (int) $subscription->user_id,
            'endpoint' => $subscription->endpoint,
            'payload' => $payload,
            'options' => $options,
        ];

        return $this->endpointResults[$subscription->endpoint] ?? $this->defaultResult;
    }
}
