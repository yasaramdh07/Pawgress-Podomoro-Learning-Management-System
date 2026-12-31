<?php

namespace App\Services\Notifications;

use App\Models\Message;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Route;
use Throwable;

class PushNotifier
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    /**
     * Jadwalkan pengiriman push alert setelah respons HTTP dikirim ke pengirim.
     * Bila dipanggil langsung dari luar siklus route HTTP (mis. CLI atau service test), jalankan langsung dengan aman.
     */
    public function dispatchAlertAfterResponse(Message $alert): void
    {
        if (Route::current() === null) {
            $this->alertCreated($alert);

            return;
        }

        $alertId = (int) $alert->getKey();
        $expectedReceiverId = (int) $alert->receiver_id;

        dispatch(function () use ($alertId, $expectedReceiverId): void {
            try {
                $fresh = Message::withTrashed()->find($alertId);
                if ($fresh === null || (int) $fresh->receiver_id !== $expectedReceiverId) {
                    return;
                }

                app(self::class)->alertCreated($fresh);
            } catch (Throwable) {
                // Kegagalan push tidak boleh pernah mengganggu alur permintaan utama.
            }
        })->afterResponse();
    }

    /**
     * Jadwalkan pengiriman push pesan biasa setelah respons HTTP dikirim ke pengirim.
     * Bila dipanggil langsung dari luar siklus route HTTP (mis. CLI atau service test), jalankan langsung dengan aman.
     */
    public function dispatchMessageAfterResponse(Message $message): void
    {
        if (Route::current() === null) {
            $this->messageCreated($message);

            return;
        }

        $messageId = (int) $message->getKey();
        $expectedReceiverId = (int) $message->receiver_id;

        dispatch(function () use ($messageId, $expectedReceiverId): void {
            try {
                $fresh = Message::withTrashed()->find($messageId);
                if ($fresh === null || (int) $fresh->receiver_id !== $expectedReceiverId) {
                    return;
                }

                app(self::class)->messageCreated($fresh);
            } catch (Throwable) {
                // Kegagalan push tidak boleh pernah mengganggu alur permintaan utama.
            }
        })->afterResponse();
    }

    /**
     * Kirim push untuk alert pasangan yang baru dibuat.
     * Memuat ulang baris dari database, melewati bila sudah terhapus atau penerima tidak valid,
     * dan tidak pernah menyertakan judul tugas yang tertaut di isi push.
     */
    public function alertCreated(Message $alert): void
    {
        try {
            if (! $alert->exists) {
                return;
            }

            $fresh = Message::withTrashed()
                ->with(['sender', 'receiver'])
                ->find($alert->getKey());

            if (
                $fresh === null
                || $fresh->trashed()
                || $fresh->kind !== Message::KIND_ALERT
                || (int) $fresh->receiver_id !== (int) $alert->receiver_id
                || (int) $fresh->sender_id === (int) $fresh->receiver_id
            ) {
                return;
            }

            $sender = $fresh->sender;
            $receiver = $fresh->receiver;
            if ($sender === null || $receiver === null) {
                return;
            }

            $partner = $sender->partner();
            if ($partner === null || (int) $partner->getKey() !== (int) $receiver->getKey()) {
                return;
            }

            $senderName = (string) $sender->name;
            $alertType = $fresh->alert_type === Message::ALERT_REMIND
                ? Message::ALERT_REMIND
                : Message::ALERT_ENCOURAGE;
            $alertBody = (string) $fresh->body;
            $targetUrl = route('alerts.index', [], false);

            $this->dispatcher->send(
                user: $receiver,
                type: NotificationLog::TYPE_ALERT,
                payload: fn (bool $hidePreview): NotificationPayload => NotificationTextBuilder::forAlert(
                    senderName: $senderName,
                    alertType: $alertType,
                    alertText: $alertBody,
                    hidePreview: $hidePreview,
                    url: $targetUrl,
                    tag: 'alert',
                ),
                dedupeKey: 'message:' . $fresh->getKey(),
            );
        } catch (Throwable) {
            // Tanpa retry di v1; galat push tidak boleh melempar exception ke pemanggil.
        }
    }

    /**
     * Kirim push untuk pesan percakapan baru.
     * Memuat ulang baris dari database dan melewati bila sudah dihapus sebelum push terkirim.
     */
    public function messageCreated(Message $message): void
    {
        try {
            if (! $message->exists) {
                return;
            }

            $fresh = Message::withTrashed()
                ->with(['sender', 'receiver'])
                ->find($message->getKey());

            if (
                $fresh === null
                || $fresh->trashed()
                || $fresh->kind !== Message::KIND_MESSAGE
                || (int) $fresh->receiver_id !== (int) $message->receiver_id
                || (int) $fresh->sender_id === (int) $fresh->receiver_id
            ) {
                return;
            }

            $sender = $fresh->sender;
            $receiver = $fresh->receiver;
            if ($sender === null || $receiver === null) {
                return;
            }

            $partner = $sender->partner();
            if ($partner === null || (int) $partner->getKey() !== (int) $receiver->getKey()) {
                return;
            }

            $senderId = (int) $sender->getKey();
            $receiverId = (int) $receiver->getKey();
            $conversationTag = 'conversation:' . min($senderId, $receiverId) . '-' . max($senderId, $receiverId);
            $senderName = (string) $sender->name;
            $messageBody = (string) $fresh->body;
            $targetUrl = route('messages.index', [], false);

            $this->dispatcher->send(
                user: $receiver,
                type: NotificationLog::TYPE_MESSAGE,
                payload: fn (bool $hidePreview): NotificationPayload => NotificationTextBuilder::forMessage(
                    senderName: $senderName,
                    messageBody: $messageBody,
                    hidePreview: $hidePreview,
                    url: $targetUrl,
                    tag: $conversationTag,
                ),
                dedupeKey: 'message:' . $fresh->getKey(),
            );
        } catch (Throwable) {
            // Tanpa retry di v1; galat push tidak boleh melempar exception ke pemanggil.
        }
    }
}
