<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyNote\ApplyTidyNoteRequest;
use App\Http\Requests\StudyNote\TidyNoteRequest;
use App\Models\StudyNote;
use App\Models\StudyNoteVersion;
use App\Services\Ai\GeminiException;
use App\Services\Ai\NoteTidyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class NoteTidyController extends Controller
{
    public function tidy(
        TidyNoteRequest $request,
        StudyNote $note,
        NoteTidyService $service
    ): JsonResponse {
        Gate::authorize('update', $note);

        $mode = (string) $request->validated('mode');
        $hasDraftContent = $request->has('content') && trim((string) $request->input('content')) !== '';
        $sourceContent = $hasDraftContent ? (string) $request->input('content') : (string) $note->content;

        try {
            $result = $hasDraftContent
                ? $service->tidyContent($request->user(), $sourceContent, $mode)
                : $service->tidy($note, $mode);
        } catch (GeminiException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'original' => $sourceContent,
            'result' => $result,
            'mode' => $mode,
        ]);
    }

    public function tidyDraft(TidyNoteRequest $request, NoteTidyService $service): JsonResponse
    {
        Gate::authorize('create', StudyNote::class);

        $mode = (string) $request->validated('mode');
        $content = (string) $request->input('content', '');

        try {
            $result = $service->tidyContent($request->user(), $content, $mode);
        } catch (GeminiException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'original' => $content,
            'result' => $result,
            'mode' => $mode,
        ]);
    }

    public function apply(
        ApplyTidyNoteRequest $request,
        StudyNote $note,
        NoteTidyService $service
    ): RedirectResponse {
        Gate::authorize('update', $note);

        $service->applyResult(
            $note,
            (string) $request->validated('content'),
            (string) $request->validated('mode')
        );

        return redirect()
            ->route('notes.show', $note)
            ->with('status', 'Catatan diperbarui dengan hasil Wabul.');
    }

    public function saveAsNew(
        ApplyTidyNoteRequest $request,
        StudyNote $note,
        NoteTidyService $service
    ): RedirectResponse {
        Gate::authorize('update', $note);

        $created = $service->saveAsNewNote(
            $request->user(),
            $note,
            (string) $request->validated('content')
        );

        return redirect()
            ->route('notes.show', $created)
            ->with('status', 'Disimpan sebagai catatan baru.');
    }

    public function restore(
        StudyNote $note,
        StudyNoteVersion $version,
        NoteTidyService $service
    ): RedirectResponse {
        Gate::authorize('update', $note);

        $service->restoreVersion($note, $version);

        return redirect()
            ->route('notes.show', $note)
            ->with('status', 'Versi sebelumnya sudah dikembalikan.');
    }
}
