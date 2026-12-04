<?php

namespace App\Services\Ai;

use App\Models\StudyNote;
use App\Models\StudyNoteVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;

class NoteTidyService
{
    public const MODE_TIDY = 'tidy';
    public const MODE_SUMMARY = 'summary';

    /** @var array<int, string> */
    public const MODES = [
        self::MODE_TIDY,
        self::MODE_SUMMARY,
    ];

    public const MAX_CHARS = 8000;
    public const HOURLY_LIMIT = 10;
    public const HOURLY_DECAY_SECONDS = 3600;

    public function __construct(private readonly GeminiService $geminiService)
    {
    }

    public function hourlyRateLimitKey(User $user): string
    {
        return 'wabul-tidy-hourly:' . $user->getKey();
    }

    /**
     * Rapikan atau ringkas catatan tersimpan menggunakan Gemini tanpa langsung mengubah DB.
     *
     * @throws GeminiException
     */
    public function tidy(StudyNote $note, string $mode): string
    {
        if (auth()->check()) {
            Gate::forUser(auth()->user())->authorize('update', $note);
        }

        $owner = auth()->user() ?? $note->user;
        if (! $owner instanceof User) {
            throw new InvalidArgumentException('Pemilik catatan tidak ditemukan.');
        }

        return $this->tidyContent($owner, (string) $note->content, $mode);
    }

    /**
     * Rapikan atau ringkas teks catatan mentah (dari detail atau form) untuk satu pengguna.
     * Hanya isi catatan yang dikirim ke Gemini, tanpa data pengguna lain.
     *
     * @throws GeminiException
     */
    public function tidyContent(User $user, string $content, string $mode): string
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException("Mode Wabul Rapihin tidak dikenal: {$mode}");
        }

        $trimmed = trim($content);
        if ($trimmed === '') {
            throw GeminiException::unavailable(
                'Isi catatan masih kosong. Tulis catatan dulu sebelum dirapikan Wabul.'
            );
        }

        if (mb_strlen($content, 'UTF-8') > self::MAX_CHARS) {
            throw GeminiException::unavailable(
                'Catatan terlalu panjang. Bagi jadi beberapa bagian dulu (maks. 8.000 karakter).'
            );
        }

        $rateKey = $this->hourlyRateLimitKey($user);
        if (RateLimiter::tooManyAttempts($rateKey, self::HOURLY_LIMIT)) {
            throw GeminiException::unavailable(
                'Batas Wabul Rapihin 10 kali per jam sudah tercapai. Tunggu sebentar lalu coba lagi ya.'
            );
        }

        $this->geminiService->assertDailyQuotaAvailable($user);

        $wrappedPayload = "<CATATAN_DATA>\n{$content}\n</CATATAN_DATA>";

        try {
            $result = $this->geminiService->generate(
                $user,
                [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $wrappedPayload],
                        ],
                    ],
                ],
                NoteTidyPrompts::systemPrompt($mode),
                [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 2400,
                ]
            );
        } catch (GeminiException $exception) {
            $msg = $exception->getMessage();
            if (str_contains($msg, 'Batas pemakaian') || str_contains($msg, 'GEMINI_API_KEY')) {
                throw $exception;
            }

            throw GeminiException::unavailable(
                'Wabul belum bisa membaca catatan ini. Coba lagi sebentar lagi.'
            );
        }

        RateLimiter::hit($rateKey, self::HOURLY_DECAY_SECONDS);

        return $result;
    }

    /**
     * Simpan versi isi sebelumnya ke riwayat (maksimal 5 versi terakhir per catatan).
     */
    public function recordVersion(StudyNote $note, string $previousContent, string $source): StudyNoteVersion
    {
        $allowedSources = [
            StudyNoteVersion::SOURCE_MANUAL,
            StudyNoteVersion::SOURCE_AI_TIDY,
            StudyNoteVersion::SOURCE_AI_SUMMARY,
        ];
        $resolvedSource = in_array($source, $allowedSources, true)
            ? $source
            : StudyNoteVersion::SOURCE_MANUAL;

        $version = StudyNoteVersion::query()->create([
            'study_note_id' => $note->getKey(),
            'content' => $previousContent,
            'source' => $resolvedSource,
            'created_at' => now(),
        ]);

        $keepIds = StudyNoteVersion::query()
            ->where('study_note_id', $note->getKey())
            ->orderByDesc('id')
            ->limit(StudyNoteVersion::MAX_VERSIONS_PER_NOTE)
            ->pluck('id');

        if ($keepIds->isNotEmpty()) {
            StudyNoteVersion::query()
                ->where('study_note_id', $note->getKey())
                ->whereNotIn('id', $keepIds)
                ->delete();
        }

        return $version;
    }

    /**
     * Terapkan hasil Wabul ke catatan sambil menyimpan versi sebelumnya.
     */
    public function applyResult(StudyNote $note, string $newContent, string $mode): StudyNote
    {
        return DB::transaction(function () use ($note, $newContent, $mode): StudyNote {
            $source = $mode === self::MODE_SUMMARY
                ? StudyNoteVersion::SOURCE_AI_SUMMARY
                : StudyNoteVersion::SOURCE_AI_TIDY;

            $this->recordVersion($note, $note->content, $source);

            $note->update([
                'content' => trim($newContent),
            ]);

            return $note->fresh();
        });
    }

    /**
     * Simpan hasil Wabul sebagai catatan baru tanpa menyentuh catatan asli.
     */
    public function saveAsNewNote(User $owner, StudyNote $original, string $newContent): StudyNote
    {
        return StudyNote::query()->create([
            'user_id' => $owner->getKey(),
            'session_id' => $original->session_id,
            'subject' => $original->subject,
            'material' => $original->material,
            'progress_percent' => $original->progress_percent,
            'content' => trim($newContent),
            'is_private' => $original->is_private,
        ]);
    }

    /**
     * Kembalikan isi catatan ke versi tersimpan yang dipilih.
     */
    public function restoreVersion(StudyNote $note, StudyNoteVersion $version): StudyNote
    {
        if ((int) $version->study_note_id !== (int) $note->getKey()) {
            abort(404);
        }

        return DB::transaction(function () use ($note, $version): StudyNote {
            $note->update([
                'content' => $version->content,
            ]);

            $version->delete();

            return $note->fresh();
        });
    }
}
