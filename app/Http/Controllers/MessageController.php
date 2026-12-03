<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\StoreMessageRequest;
use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request, MessageService $service): View
    {
        Gate::authorize('viewAny', Message::class);

        $user = $request->user();
        $conversation = $service->conversationFor($user);

        return view('pages.messages.index', [
            'user' => $user,
            'partner' => $conversation['partner'],
            'messages' => $conversation['messages'],
        ]);
    }

    public function store(StoreMessageRequest $request, MessageService $service): RedirectResponse
    {
        Gate::authorize('create', Message::class);

        $service->send($request->user(), $request->validated('body'));

        return redirect()
            ->route('messages.index')
            ->with('status', 'Pesan terkirim.');
    }

    public function show(Request $request, Message $message): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $message);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'receiver_id' => $message->receiver_id,
                'body' => $message->body,
                'read_at' => $message->read_at?->toIso8601String(),
            ]);
        }

        return redirect()->route('messages.index');
    }

    public function markRead(Request $request, MessageService $service): JsonResponse|RedirectResponse
    {
        $marked = $service->markAllRead($request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'marked' => $marked,
                'unread_count' => 0,
            ]);
        }

        return redirect()->route('messages.index');
    }

    public function unreadCount(Request $request, MessageService $service): JsonResponse
    {
        return response()->json([
            'unread_count' => $service->unreadCountFor($request->user()),
        ]);
    }

    public function destroy(Message $message, MessageService $service): RedirectResponse
    {
        Gate::authorize('delete', $message);

        $service->delete($message);

        return redirect()
            ->route('messages.index')
            ->with('status', 'Pesan dihapus.');
    }
}
