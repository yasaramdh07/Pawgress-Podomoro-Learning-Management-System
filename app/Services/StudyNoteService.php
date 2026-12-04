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

    public function __construct(private readonly SubjectService $subjectService)
    {
    }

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

        if (! empty($filters['date'])) {
            $day = Carbon::parse((string) $filters['date'], 'Asia/Jakarta');
            $query->whereBetween('created_at', [
                $day->copy()->startOfDay()->utc(),
                $day->copy()->endOfDay()->utc(),
            ]);
        }

        $notes = $query
            ->latest('created_at')
            ->latest('id')
            ->get();

        if (! empty($filters['subject'])) {
            $targetKey = $this->subjectService->key((string) $filters['subject']);
            if ($targetKey !== '') {
                $notes = $notes
                    ->filter(fn (StudyNote $note): bool => $this->subjectService->key($note->subject) === $targetKey)
                    ->values();
            }
        }

        return $notes;
    }

    /**
     * Distinct subjects used by this user in study notes and focus sessions.
     *
     * @return array<int, string>
     */
    public function subjectSuggestions(User $user): array
    {
        return $this->subjectService->subjectsFor($user);
    }

    /**
     * Distinct subjects visible to this user for list filtering.
     *
     * @return array<int, string>
     */
    public function filterSubjects(User $user): array
    {
        $subjects = StudyNote::query()
            ->visibleTo($user)
            ->where('subject', '!=', '')
            ->latest('id')
            ->pluck('subject');

        $map = [];
        foreach ($subjects as $raw) {
            $normalized = $this->subjectService->normalize((string) $raw);
            if ($normalized === '') {
                continue;
            }
            $key = $this->subjectService->key($normalized);
            if (! isset($map[$key])) {
                $map[$key] = $normalized;
            }
        }

        $list = array_values($map);
        usort($list, static fn (string $a, string $b): int => strcasecmp($a, $b) ?: strcmp($a, $b));

        return $list;
    }

    /**
     * Summarize user's total focus minutes (from sessions) and latest note per subject
     * matching case-insensitively and ignoring extra whitespace.
     *
     * @return Collection<int, array{subject: string, focus_minutes: int, latest_note: ?StudyNote}>
     */
    public function subjectSummaries(User $user): Collection
    {
        $groups = [];

        $notes = StudyNote::query()
            ->where('user_id', $user->getKey())
            ->where('subject', '!=', '')
            ->latest('created_at')
            ->latest('id')
            ->get();

        foreach ($notes as $note) {
            $normalized = $this->subjectService->normalize($note->subject);
            if ($normalized === '') {
                continue;
            }
            $key = $this->subjectService->key($normalized);
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'subject' => $normalized,
                    'total_sec' => 0,
                    'latest_note' => $note,
                ];
            }
        }

        $sessions = FocusSession::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->latest('id')
            ->get(['id', 'subject', 'actual_focus_sec']);

        foreach ($sessions as $session) {
            $normalized = $this->subjectService->normalize((string) $session->subject);
            if ($normalized === '') {
                continue;
            }
            $key = $this->subjectService->key($normalized);
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'subject' => $normalized,
                    'total_sec' => 0,
                    'latest_note' => null,
                ];
            }
            $groups[$key]['total_sec'] += (int) $session->actual_focus_sec;
        }

        return collect($groups)
            ->map(static fn (array $group): array => [
                'subject' => $group['subject'],
                'focus_minutes' => (int) floor($group['total_sec'] / 60),
                'latest_note' => $group['latest_note'],
            ])
            ->sort(static function (array $a, array $b): int {
                return ($b['focus_minutes'] <=> $a['focus_minutes'])
                    ?: strcasecmp($a['subject'], $b['subject']);
            })
            ->values();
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

        $subject = $session->subject !== null
            ? $this->subjectService->normalize($session->subject)
            : '';

        if ($subject === '' && $session->task) {
            $subject = mb_substr($this->subjectService->normalize($session->task->title), 0, SubjectService::MAX_LENGTH, 'UTF-8');
        }

        return [
            'session_id' => $session->id,
            'subject' => $subject,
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
            'subject' => $this->subjectService->normalize((string) $data['subject']),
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
            'subject' => $this->subjectService->normalize((string) $data['subject']),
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
