<?php

namespace App\Services;

use App\Models\MusicTrack;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MusicService
{
    public function __construct(private readonly YouTubeUrlParser $parser)
    {
    }

    /**
     * @return Collection<int, MusicTrack>
     */
    public function listFor(User $user): Collection
    {
        return MusicTrack::query()
            ->where('user_id', $user->getKey())
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(User $user, array $data): MusicTrack
    {
        $parsed = $this->parser->parse((string) ($data['youtube_url'] ?? ''));
        if ($parsed === null) {
            throw ValidationException::withMessages([
                'youtube_url' => 'Link harus berupa URL video atau playlist YouTube yang valid.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $parsed): MusicTrack {
            $nextPosition = ((int) MusicTrack::query()
                ->where('user_id', $user->getKey())
                ->max('position')) + 1;

            return MusicTrack::query()->create([
                'user_id' => $user->getKey(),
                'title' => trim((string) $data['title']),
                'youtube_url' => $parsed['canonical_url'],
                'youtube_id' => $parsed['youtube_id'],
                'kind' => $parsed['kind'],
                'position' => $nextPosition,
            ]);
        });
    }

    public function updateTitle(MusicTrack $track, string $title): MusicTrack
    {
        $track->update([
            'title' => trim($title),
        ]);

        return $track->fresh();
    }

    public function delete(MusicTrack $track): void
    {
        DB::transaction(function () use ($track): void {
            $userId = $track->user_id;
            $track->delete();

            $remaining = MusicTrack::query()
                ->where('user_id', $userId)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            foreach ($remaining as $index => $item) {
                $item->update(['position' => $index + 1]);
            }
        });
    }

    public function move(MusicTrack $track, string $direction): void
    {
        DB::transaction(function () use ($track, $direction): void {
            $tracks = MusicTrack::query()
                ->where('user_id', $track->user_id)
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->values();

            $currentIndex = $tracks->search(fn (MusicTrack $item): bool => $item->id === $track->id);
            if ($currentIndex === false) {
                return;
            }

            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if ($targetIndex < 0 || $targetIndex >= $tracks->count()) {
                return;
            }

            $array = $tracks->all();
            $temp = $array[$currentIndex];
            $array[$currentIndex] = $array[$targetIndex];
            $array[$targetIndex] = $temp;

            foreach ($array as $idx => $item) {
                $item->update(['position' => $idx + 1]);
            }
        });
    }
}
