<?php

namespace App\Services;

use App\Models\FocusSession;
use App\Models\StudyNote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class StudyNoteService
{
    public const FILTER_ALL = 'all';
    public const FILTER_MINE = 'mine';
    public const FILTER_PARTNER = 'partner';

    /** @var array<int, string> */
    public const FILTERS = [
        self::FILTER_ALL,
        self::FILTER_MINE,
        self::FILTER_PARTNER,
    ];

    /**
     * @param  array{filter?: string, subject?: string, date?: string}  $filters
     * @return Collection<int, StudyNote>
     */
    public function listNotes(User $user, array $filters = []): Collection
    {
        $filter = in_array($filters['filter'] ?? '', self::FILTERS, true)
            ? $filters['filter']
            : self::FILTER_ALL;

        $query = StudyNote::query()
            ->with(['user:id,name,username,avatar_path', 'session:id,actual_focus_sec,subject']);

        match ($filter) {
            self::FILTER_MINE => $query->where('user_id', $user->getKey()),
            self::FILTER_PARTNER => $query
                ->where('user_id', '!=', $user->getKey())
                ->where('is_private', false),
            default => $query->visibleTo($user),
        };

        if (! empty($filters['subject'])) {
            $query->where('subject', trim((string) $filters['subject']));
        }

        if (! empty($filters['date'])) {
            $day = Carbon::parse((string) $filters['date'], 'Asia/Jakarta');
            $query->whereBetween('created_at', [
                $day->copy()->startOfDay()->utc(),
                $day->copy()->endOfDay()->utc(),
            ]);
        }

        return $query
            ->latest('created_at')
            ->latest('id')
            ->get();
    }

    /**
     * Distinct subjects used by this user in study notes and focus sessions.
     *
     * @return array<int, string>
     */
    public function subjectSuggestions(User $user): array
    {
        $noteSubjects = StudyNote::query()
            ->where('user_id', $user->getKey())
            ->where('subject', '!=', '')
            ->distinct()
            ->pluck('subject');

        $sessionSubjects = FocusSession::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->distinct()
            ->pluck('subject');

        return $noteSubjects
            ->merge($sessionSubjects)
            ->unique()
            ->sort(fn (string $a, string $b) => strcasecmp($a, $b))
            ->values()
            ->all();
    }

    /**
     * Distinct subjects visible to this user for list filtering.
     *
     * @return array<int, string>
     */
    public function filterSubjects(User $user): array
    {
        return StudyNote::query()
            ->visibleTo($user)
            ->where('subject', '!=', '')
            ->distinct()
            ->orderBy('subject')
            ->pluck('subject')
            ->all();
    }

    /**
     * Summarize user's total focus minutes (from sessions) and latest note per subject.
     *
     * @return Collection<int, array{subject: string, focus_minutes: int, latest_note: ?StudyNote}>
     */
    public function subjectSummaries(User $user): Collection
    {
        $sessionTotals = FocusSession::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->selectRaw('subject, SUM(actual_focus_sec) as total_sec')
            ->groupBy('subject')
            ->pluck('total_sec', 'subject');

        $latestNotes = StudyNote::query()
            ->where('user_id', $user->getKey())
            ->latest('created_at')
            ->latest('id')
            ->get()
            ->unique('subject')
            ->keyBy('subject');

        $subjects = $sessionTotals->keys()
            ->merge($latestNotes->keys())
            ->unique()
            ->values();

        return $subjects->map(function (string $subject) use ($sessionTotals, $latestNotes): array {
            $totalSec = (int) ($sessionTotals->get($subject) ?? 0);

            return [
                'subject' => $subject,
                'focus_minutes' => (int) floor($totalSec / 60),
                'latest_note' => $latestNotes->get($subject),
            ];
        })->sortByDesc('focus_minutes')->values();
    }

    /**
     * Prefill form fields when coming from a focus session summary.
     *
     * @return array{session_id: int, subject: string, duration_min: int}
     */
    public function prefillFromSession(User $user, int $sessionId): array
    {
        $session = FocusSession::query()
            ->with('task:id,title')
            ->findOrFail($sessionId);

        Gate::forUser($user)->authorize('view', $session);

        return [
            'session_id' => $session->id,
            'subject' => (string) ($session->subject ?: ($session->task?->title ?? '')),
            'duration_min' => $session->actualFocusMinutes(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): StudyNote
    {
        return StudyNote::create([
            'user_id' => $user->getKey(),
            'session_id' => ! empty($data['session_id']) ? (int) $data['session_id'] : null,
            'subject' => trim((string) $data['subject']),
            'material' => trim((string) $data['material']),
            'progress_percent' => (int) $data['progress_percent'],
            'content' => trim((string) $data['content']),
            'is_private' => (bool) ($data['is_private'] ?? false),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StudyNote $note, array $data): StudyNote
    {
        $note->update([
            'subject' => trim((string) $data['subject']),
            'material' => trim((string) $data['material']),
            'progress_percent' => (int) $data['progress_percent'],
            'content' => trim((string) $data['content']),
            'is_private' => (bool) ($data['is_private'] ?? false),
        ]);

        return $note->fresh();
    }

    public function delete(StudyNote $note): void
    {
        $note->delete();
    }
}
