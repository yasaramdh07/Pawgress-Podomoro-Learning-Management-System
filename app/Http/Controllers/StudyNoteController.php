<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyNote\StoreStudyNoteRequest;
use App\Http\Requests\StudyNote\UpdateStudyNoteRequest;
use App\Models\StudyNote;
use App\Models\StudyNoteVersion;
use App\Services\Ai\NoteTidyService;
use App\Services\StudyNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudyNoteController extends Controller
{
    public function index(Request $request, StudyNoteService $service): View
    {
        Gate::authorize('viewAny', StudyNote::class);

        $user = $request->user();
        $filter = (string) $request->query('filter', StudyNoteService::FILTER_ALL);
        if (! in_array($filter, StudyNoteService::FILTERS, true)) {
            $filter = StudyNoteService::FILTER_ALL;
        }

        $subject = trim((string) $request->query('subject', ''));
        $date = trim((string) $request->query('date', ''));

        $notes = $service->listNotes($user, [
            'filter' => $filter,
            'subject' => $subject,
            'date' => $date,
        ]);

        return view('pages.notes.index', [
            'notes' => $notes,
            'filter' => $filter,
            'selectedSubject' => $subject,
            'selectedDate' => $date,
            'filterSubjects' => $service->filterSubjects($user),
            'summaries' => $service->subjectSummaries($user),
            'user' => $user,
        ]);
    }

    public function create(Request $request, StudyNoteService $service): View
    {
        Gate::authorize('create', StudyNote::class);

        $user = $request->user();
        $prefill = null;

        if ($request->filled('session_id')) {
            $prefill = $service->prefillFromSession($user, $request->integer('session_id'));
        }

        return view('pages.notes.create', [
            'prefill' => $prefill,
            'suggestions' => $service->subjectSuggestions($user),
        ]);
    }

    public function store(StoreStudyNoteRequest $request, StudyNoteService $service): RedirectResponse
    {
        Gate::authorize('create', StudyNote::class);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $note = $service->create($request->user(), $data);

        return redirect()
            ->route('notes.show', $note)
            ->with('status', 'Catatan disimpan.');
    }

    public function show(Request $request, StudyNote $note): View
    {
        Gate::authorize('view', $note);

        $note->load(['user:id,name,username,avatar_path', 'session:id,actual_focus_sec,started_at', 'versions']);

        return view('pages.notes.show', [
            'note' => $note,
            'canEdit' => $request->user()->can('update', $note),
            'latestVersion' => $note->versions->first(),
            'versionsCount' => $note->versions->count(),
        ]);
    }

    public function edit(Request $request, StudyNote $note, StudyNoteService $service): View
    {
        Gate::authorize('update', $note);

        return view('pages.notes.edit', [
            'note' => $note,
            'suggestions' => $service->subjectSuggestions($request->user()),
        ]);
    }

    public function update(
        UpdateStudyNoteRequest $request,
        StudyNote $note,
        StudyNoteService $service,
        NoteTidyService $tidyService
    ): RedirectResponse {
        Gate::authorize('update', $note);

        $data = $request->validated();
        $data['is_private'] = $request->boolean('is_private');

        $tidySource = (string) $request->input('tidy_source', '');
        if (
            in_array($tidySource, [StudyNoteVersion::SOURCE_AI_TIDY, StudyNoteVersion::SOURCE_AI_SUMMARY], true)
            && $note->content !== trim((string) $data['content'])
        ) {
            $tidyService->recordVersion($note, $note->content, $tidySource);
        }

        $service->update($note, $data);

        return redirect()
            ->route('notes.show', $note)
            ->with('status', 'Catatan diperbarui.');
    }

    public function destroy(StudyNote $note, StudyNoteService $service): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $service->delete($note);

        return redirect()
            ->route('notes.index')
            ->with('status', 'Catatan dihapus.');
    }
}
