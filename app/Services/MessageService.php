<?php

namespace App\Services;

use App\Models\Message;
use App\Models\User;
use App\Services\Notifications\PushNotifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class MessageService
{
    public const MAX_PER_MINUTE = 30;
    public const RATE_DECAY_SECONDS = 60;

    public function unreadCountFor(User $user): int
    {
        if (! $user->exists) {
            return 0;
        }

        return Message::query()
            ->regularMessages()
            ->where('receiver_id', $user->getKey())
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Load conversation between the user and their partner (including soft-deleted entries).
     *
     * @return array{partner: ?User, messages: Collection<int, Message>}
     */
    public function conversationFor(User $user): array
    {
        $partner = $user->partner();
        if (! $partner) {
            return [
                'partner' => null,
                'messages' => collect(),
            ];
        }

        $messages = Message::withTrashed()
            ->regularMessages()
            ->with(['sender:id,name,username,avatar_path'])
            ->betweenUsers($user, $partner)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return [
            'partner' => $partner,
            'messages' => $messages,
        ];
    }

    /**
     * Send a message to the partner, enforcing 30 messages per minute per user.
     *
     * @throws ValidationException
     */
    public function send(User $sender, string $body): Message
    {
        $partner = $sender->partner();
        if (! $partner) {
            throw ValidationException::withMessages([
                'body' => 'Belum ada akun pasangan untuk dikirimi pesan.',
            ]);
        }

        $rateKey = $this->rateLimitKey($sender);
        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($rateKey);

            throw ValidationException::withMessages([
                'body' => "Terlalu banyak pesan dikirim. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($rateKey, self::RATE_DECAY_SECONDS);

        $message = Message::create([
            'sender_id' => $sender->getKey(),
            'receiver_id' => $partner->getKey(),
            'body' => trim($body),
            'kind' => Message::KIND_MESSAGE,
        ]);

        app(PushNotifier::class)->dispatchMessageAfterResponse($message);

        return $message;
    }

    /**
     * Mark all unread incoming messages for this user as read.
     */
    public function markAllRead(User $receiver): int
    {
        return Message::query()
            ->regularMessages()
            ->where('receiver_id', $receiver->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function delete(Message $message): void
    {
        $message->delete();
    }

    public function rateLimitKey(User $sender): string
    {
        return 'messages:send:' . $sender->getKey();
    }
}
