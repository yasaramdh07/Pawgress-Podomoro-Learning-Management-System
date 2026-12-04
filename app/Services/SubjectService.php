<?php

namespace App\Services;

use App\Models\FocusSession;
use App\Models\StudyNote;
use App\Models\User;

class SubjectService
{
    public const NEW_OPTION_VALUE = '__new__';

    public const MAX_LENGTH = 60;

    /**
     * Rapikan nama mata pelajaran: trim dan ubah spasi berlebih menjadi satu spasi.
     */
    public function normalize(string $s): string
    {
        return preg_replace('/\s+/u', ' ', trim($s)) ?? '';
    }

    /**
     * Kunci perbandingan tanpa membedakan huruf besar/kecil dan spasi berlebih.
     */
    public function key(string $s): string
    {
        return mb_strtolower($this->normalize($s), 'UTF-8');
    }

    /**
     * Daftar mata pelajaran unik milik pengguna (sumber utama: study_notes, digabung focus_sessions).
     *
     * @return array<int, string>
     */
    public function subjectsFor(User $user): array
    {
        $noteSubjects = StudyNote::query()
            ->where('user_id', $user->getKey())
            ->where('subject', '!=', '')
            ->latest('id')
            ->pluck('subject');

        $sessionSubjects = FocusSession::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->latest('id')
            ->pluck('subject');

        $map = [];

        foreach ($noteSubjects as $raw) {
            $normalized = $this->normalize((string) $raw);
            if ($normalized === '') {
                continue;
            }
            $key = $this->key($normalized);
            if (! isset($map[$key])) {
                $map[$key] = $normalized;
            }
        }

        foreach ($sessionSubjects as $raw) {
            $normalized = $this->normalize((string) $raw);
            if ($normalized === '') {
                continue;
            }
            $key = $this->key($normalized);
            if (! isset($map[$key])) {
                $map[$key] = $normalized;
            }
        }

        $list = array_values($map);
        usort($list, static fn (string $a, string $b): int => strcasecmp($a, $b) ?: strcmp($a, $b));

        return $list;
    }
}
