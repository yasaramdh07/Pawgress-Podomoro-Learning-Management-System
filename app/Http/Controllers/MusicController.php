<?php

namespace App\Http\Controllers;

use App\Http\Requests\Music\StoreMusicTrackRequest;
use App\Http\Requests\Music\UpdateMusicTrackRequest;
use App\Models\MusicTrack;
use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MusicController extends Controller
{
    public function index(Request $request, MusicService $service): View
    {
        Gate::authorize('viewAny', MusicTrack::class);

        return view('pages.music.index', [
            'tracks' => $service->listFor($request->user()),
        ]);
    }

    public function tracksJson(Request $request, MusicService $service): JsonResponse
    {
        Gate::authorize('viewAny', MusicTrack::class);

        $tracks = $service->listFor($request->user())->map(static fn (MusicTrack $track): array => [
            'id' => $track->id,
            'title' => $track->title,
            'youtube_id' => $track->youtube_id,
            'kind' => $track->kind,
            'position' => $track->position,
        ])->values();

        return response()->json([
            'tracks' => $tracks,
        ]);
    }

    public function store(StoreMusicTrackRequest $request, MusicService $service): RedirectResponse
    {
        Gate::authorize('create', MusicTrack::class);

        $service->create($request->user(), $request->validated());

        return redirect()
            ->route('music.index')
            ->with('status', 'Musik ditambahkan.');
    }

    public function update(
        UpdateMusicTrackRequest $request,
        MusicTrack $track,
        MusicService $service
    ): RedirectResponse {
        Gate::authorize('update', $track);

        $service->updateTitle($track, (string) $request->validated('title'));

        return redirect()
            ->route('music.index')
            ->with('status', 'Judul musik diperbarui.');
    }

    public function move(
        Request $request,
        MusicTrack $track,
        MusicService $service
    ): RedirectResponse {
        Gate::authorize('update', $track);

        $validated = $request->validate([
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $service->move($track, $validated['direction']);

        return redirect()->route('music.index');
    }

    public function destroy(MusicTrack $track, MusicService $service): RedirectResponse
    {
        Gate::authorize('delete', $track);

        $service->delete($track);

        return redirect()
            ->route('music.index')
            ->with('status', 'Musik dihapus.');
    }
}
