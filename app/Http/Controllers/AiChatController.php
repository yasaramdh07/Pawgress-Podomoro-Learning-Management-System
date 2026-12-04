<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\AskWabulRequest;
use App\Services\Ai\GeminiException;
use App\Services\Ai\GeminiService;
use App\Services\Ai\WabulChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiChatController extends Controller
{
    public function index(
        Request $request,
        WabulChatService $chatService,
        GeminiService $geminiService
    ): View {
        $user = $request->user();

        return view('pages.ai.index', [
            'user' => $user,
            'messages' => $chatService->historyFor($user),
            'remainingQuota' => $geminiService->remainingToday($user),
            'dailyLimit' => $geminiService->dailyLimit(),
        ]);
    }

    public function ask(AskWabulRequest $request, WabulChatService $chatService): RedirectResponse
    {
        try {
            $chatService->ask($request->user(), $request->validated('message'));
        } catch (GeminiException $exception) {
            return redirect()
                ->route('ai.index')
                ->withInput()
                ->with('ai_error', $exception->getMessage());
        }

        return redirect()
            ->route('ai.index')
            ->with('ai_just_replied', true);
    }

    public function weeklyAnalysis(Request $request, WabulChatService $chatService): RedirectResponse
    {
        try {
            $chatService->weeklyAnalysis($request->user());
        } catch (GeminiException $exception) {
            return redirect()
                ->route('ai.index')
                ->with('ai_error', $exception->getMessage());
        }

        return redirect()
            ->route('ai.index')
            ->with('ai_just_replied', true);
    }

    public function destroyHistory(Request $request, WabulChatService $chatService): RedirectResponse
    {
        $chatService->clearHistory($request->user());

        return redirect()
            ->route('ai.index')
            ->with('status', 'Riwayat obrolan Wabul dihapus.');
    }
}
