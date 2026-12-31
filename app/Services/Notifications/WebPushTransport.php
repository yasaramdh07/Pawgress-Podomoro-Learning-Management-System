<?php

namespace App\Services\Notifications;

use App\Models\PushSubscription;
use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\NullLogger;
use Throwable;

class WebPushTransport implements PushTransport
{
    public function send(PushSubscription $subscription, NotificationPayload $payload, array $options = []): PushResult
    {
        $vapidPublic = trim((string) config('pawgress.push.vapid.public_key', ''));
        $vapidPrivate = trim((string) config('pawgress.push.vapid.private_key', ''));
        $vapidSubject = trim((string) config('pawgress.push.vapid.subject', ''));

        if ($vapidPublic === '' || $vapidPrivate === '' || $vapidSubject === '') {
            return PushResult::failed(null, 'vapid_not_configured');
        }

        // Validasi ulang endpoint sebelum koneksi keluar (perlindungan SSRF berlapis)
        $allowedSuffixes = (array) config('pawgress.push.allowed_host_suffixes', []);
        if (PushEndpointValidator::validateEndpoint($subscription->endpoint, $allowedSuffixes) !== null) {
            return PushResult::failed(null, 'invalid_endpoint');
        }

        $connectTimeout = max(1, (int) config('pawgress.push.connect_timeout_seconds', 3));
        $totalTimeout = max($connectTimeout, (int) config('pawgress.push.timeout_seconds', 5));
        $ttl = isset($options['TTL']) ? max(0, (int) $options['TTL']) : 3600;
        $urgency = isset($options['urgency']) && in_array($options['urgency'], ['very-low', 'low', 'normal', 'high'], true)
            ? $options['urgency']
            : 'normal';

        try {
            $httpClient = new Client([
                'connect_timeout' => $connectTimeout,
                'timeout' => $totalTimeout,
                'allow_redirects' => false,
                'http_errors' => false,
            ]);

            $webPush = new WebPush(
                auth: [
                    'VAPID' => [
                        'subject' => $vapidSubject,
                        'publicKey' => $vapidPublic,
                        'privateKey' => $vapidPrivate,
                    ],
                ],
                defaultOptions: [
                    'TTL' => $ttl,
                    'urgency' => $urgency,
                ],
                client: $httpClient,
                logger: new NullLogger(),
            );

            $encoding = in_array($subscription->content_encoding, PushSubscription::ALLOWED_ENCODINGS, true)
                ? $subscription->content_encoding
                : PushSubscription::ENCODING_AES128GCM;

            $target = Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->p256dh,
                'authToken' => $subscription->auth,
                'contentEncoding' => $encoding,
            ]);

            $report = $webPush->sendOneNotification(
                $target,
                $payload->toJson(),
                [
                    'TTL' => $ttl,
                    'urgency' => $urgency,
                ]
            );

            $statusCode = $report->getResponse()?->getStatusCode();

            if ($report->isSuccess()) {
                return PushResult::sent($statusCode ?? 201);
            }

            if ($report->isSubscriptionExpired()) {
                return PushResult::expired($statusCode ?? 410);
            }

            return PushResult::failed(
                $statusCode,
                $statusCode !== null ? 'http_' . $statusCode : 'transport_rejected'
            );
        } catch (Throwable) {
            // Jangan pernah mencatat kunci privat VAPID atau isi payload ke log
            return PushResult::failed(null, 'transport_exception');
        }
    }
}
