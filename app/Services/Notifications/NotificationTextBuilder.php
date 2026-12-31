<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;

class NotificationTextBuilder
{
    public const DEFAULT_MAX_CHARS = 120;
    public const NAME_MAX_CHARS = 40;

    /**
     * Bersihkan teks masukan pengguna sebagai teks biasa (tanpa kontrol karakter)
     * dan potong maksimal $maxChars karakter dengan akhiran "...".
     */
    public static function truncatePlainText(string $text, int $maxChars = self::DEFAULT_MAX_CHARS): string
    {
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
        $cleaned = preg_replace('/\s+/u', ' ', trim($cleaned)) ?? '';

        if ($maxChars <= 3) {
            return mb_substr($cleaned, 0, max(0, $maxChars));
        }

        if (mb_strlen($cleaned) <= $maxChars) {
            return $cleaned;
        }

        return rtrim(mb_substr($cleaned, 0, $maxChars - 3)) . '...';
    }

    /**
     * Validasi bahwa tautan notifikasi adalah jalur internal situs yang sama (diawali satu "/").
     * Tautan luar situs, protocol-relative "//", atau skema berbahaya diganti "/".
     */
    public static function safeInternalUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return '/';
        }

        if (! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\')) {
            return '/';
        }

        return $trimmed;
    }

    public static function forTest(string $url = '/notifikasi'): NotificationPayload
    {
        return new NotificationPayload(
            title: 'Tes dari Wabul',
            body: 'Notifikasi berhasil sampai.',
            url: $url,
            tag: 'test',
            type: NotificationLog::TYPE_TEST,
        );
    }

    public static function forAlert(
        string $senderName,
        string $alertType,
        string $alertText,
        bool $hidePreview = false,
        string $url = '/alerts',
        string $tag = 'alert',
    ): NotificationPayload {
        $name = self::truncatePlainText($senderName, self::NAME_MAX_CHARS) ?: 'Pasangan';

        if ($hidePreview) {
            return new NotificationPayload(
                title: "Alert dari {$name}",
                body: 'Ada alert baru buat kamu.',
                url: $url,
                tag: $tag,
                type: NotificationLog::TYPE_ALERT,
            );
        }

        $title = $alertType === 'remind'
            ? "{$name} ngingetin kamu"
            : "Alert dari {$name}";

        $body = self::truncatePlainText($alertText, self::DEFAULT_MAX_CHARS);
        if ($body === '') {
            $body = 'Ada alert baru buat kamu.';
        }

        return new NotificationPayload(
            title: $title,
            body: $body,
            url: $url,
            tag: $tag,
            type: NotificationLog::TYPE_ALERT,
        );
    }

    public static function forMessage(
        string $senderName,
        string $messageBody,
        bool $hidePreview = false,
        string $url = '/messages',
        string $tag = 'message',
    ): NotificationPayload {
        $name = self::truncatePlainText($senderName, self::NAME_MAX_CHARS) ?: 'Pasangan';

        if ($hidePreview) {
            return new NotificationPayload(
                title: "Pesan dari {$name}",
                body: 'Ada pesan baru.',
                url: $url,
                tag: $tag,
                type: NotificationLog::TYPE_MESSAGE,
            );
        }

        $body = self::truncatePlainText($messageBody, self::DEFAULT_MAX_CHARS);
        if ($body === '') {
            $body = 'Ada pesan baru.';
        }

        return new NotificationPayload(
            title: "Pesan dari {$name}",
            body: $body,
            url: $url,
            tag: $tag,
            type: NotificationLog::TYPE_MESSAGE,
        );
    }

    public static function forTaskDeadline(
        string $slot,
        string $taskTitle,
        bool $hidePreview = false,
        string $url = '/tasks',
        string $tag = 'task-deadline',
    ): NotificationPayload {
        [$title, $genericBody] = match ($slot) {
            'evening' => ['Besok ada deadline', 'Ada tugas yang jatuh tempo besok.'],
            'morning' => ['Deadline hari ini', 'Ada tugas yang jatuh tempo hari ini.'],
            default => ['Deadline 2 jam lagi', 'Ada tugas yang segera jatuh tempo.'],
        };

        $body = $hidePreview
            ? $genericBody
            : (self::truncatePlainText($taskTitle, self::DEFAULT_MAX_CHARS) ?: $genericBody);

        return new NotificationPayload(
            title: $title,
            body: $body,
            url: $url,
            tag: $tag,
            type: NotificationLog::TYPE_TASK_DEADLINE,
        );
    }

    public static function forTimer(
        string $endedPhase,
        string $url = '/timer',
        string $tag = 'timer',
    ): NotificationPayload {
        [$title, $body] = $endedPhase === 'focus'
            ? ['Fokus selesai', 'Waktunya jeda, minum dulu.']
            : ['Jeda habis', 'Balik fokus yuk.'];

        return new NotificationPayload(
            title: $title,
            body: $body,
            url: $url,
            tag: $tag,
            type: NotificationLog::TYPE_TIMER,
        );
    }

    public static function forAgenda(
        string $eventTitle,
        bool $hidePreview = false,
        string $url = '/schedules?tab=agenda',
        string $tag = 'agenda',
    ): NotificationPayload {
        $genericBody = 'Ada agenda sebentar lagi.';
        $body = $hidePreview
            ? $genericBody
            : (self::truncatePlainText($eventTitle, self::DEFAULT_MAX_CHARS) ?: $genericBody);

        return new NotificationPayload(
            title: '30 menit lagi',
            body: $body,
            url: $url,
            tag: $tag,
            type: NotificationLog::TYPE_AGENDA,
        );
    }
}
