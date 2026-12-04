<?php

namespace App\Console\Commands;

use App\Models\FocusSession;
use App\Models\StudyNote;
use App\Models\User;
use App\Services\SubjectService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeSubjectsCommand extends Command
{
    protected $signature = 'pawgress:normalize-subjects {--dry-run : Tampilkan ringkasan perubahan tanpa menyimpan ke database}';

    protected $description = 'Rapikan dan satukan variasi penulisan mata pelajaran pada study_notes dan focus_sessions per pengguna';

    public function handle(SubjectService $subjectService): int
    {
        $noteUpdates = [];
        $sessionUpdates = [];

        $users = User::query()->orderBy('id')->get();

        foreach ($users as $user) {
            $canonicalByKey = [];

            $notes = StudyNote::query()
                ->where('user_id', $user->getKey())
                ->orderByDesc('id')
                ->get(['id', 'subject']);

            foreach ($notes as $note) {
                $normalized = $subjectService->normalize((string) $note->subject);
                if ($normalized === '') {
                    continue;
                }
                $key = $subjectService->key($normalized);
                if (! isset($canonicalByKey[$key])) {
                    $canonicalByKey[$key] = $normalized;
                }
            }

            $sessions = FocusSession::query()
                ->where('user_id', $user->getKey())
                ->whereNotNull('subject')
                ->orderByDesc('id')
                ->get(['id', 'subject']);

            foreach ($sessions as $session) {
                $normalized = $subjectService->normalize((string) $session->subject);
                if ($normalized === '') {
                    continue;
                }
                $key = $subjectService->key($normalized);
                if (! isset($canonicalByKey[$key])) {
                    $canonicalByKey[$key] = $normalized;
                }
            }

            foreach ($notes as $note) {
                $normalized = $subjectService->normalize((string) $note->subject);
                if ($normalized === '') {
                    continue;
                }
                $key = $subjectService->key($normalized);
                $target = $canonicalByKey[$key] ?? $normalized;

                if ($note->subject !== $target) {
                    $noteUpdates[] = [
                        'id' => $note->id,
                        'user' => $user->username,
                        'old' => $note->subject,
                        'new' => $target,
                    ];
                }
            }

            foreach ($sessions as $session) {
                $normalized = $subjectService->normalize((string) $session->subject);
                $target = $normalized === ''
                    ? null
                    : ($canonicalByKey[$subjectService->key($normalized)] ?? $normalized);

                if ($session->subject !== $target) {
                    $sessionUpdates[] = [
                        'id' => $session->id,
                        'user' => $user->username,
                        'old' => $session->subject,
                        'new' => $target,
                    ];
                }
            }
        }

        $total = count($noteUpdates) + count($sessionUpdates);

        if ($total === 0) {
            $this->info('Semua nama mata pelajaran sudah rapi. Tidak ada perubahan.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Ditemukan %d perubahan (study_notes: %d, focus_sessions: %d).',
            $total,
            count($noteUpdates),
            count($sessionUpdates)
        ));

        foreach ($noteUpdates as $change) {
            $this->line(sprintf(
                '  [note #%d @%s] "%s" -> "%s"',
                $change['id'],
                $change['user'],
                $change['old'],
                $change['new']
            ));
        }

        foreach ($sessionUpdates as $change) {
            $this->line(sprintf(
                '  [session #%d @%s] "%s" -> %s',
                $change['id'],
                $change['user'],
                $change['old'],
                $change['new'] === null ? 'NULL' : '"' . $change['new'] . '"'
            ));
        }

        if ($this->option('dry-run')) {
            $this->warn('[Dry Run] Tidak ada perubahan yang disimpan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($noteUpdates, $sessionUpdates): void {
            foreach ($noteUpdates as $change) {
                StudyNote::query()
                    ->whereKey($change['id'])
                    ->update(['subject' => $change['new']]);
            }

            foreach ($sessionUpdates as $change) {
                FocusSession::query()
                    ->whereKey($change['id'])
                    ->update(['subject' => $change['new']]);
            }
        });

        $this->info('Normalisasi nama mata pelajaran selesai disimpan.');

        return self::SUCCESS;
    }
}
