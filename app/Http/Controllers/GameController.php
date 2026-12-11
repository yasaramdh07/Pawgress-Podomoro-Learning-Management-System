<?php

namespace App\Http\Controllers;

use App\Http\Requests\Game\StoreGameScoreRequest;
use App\Models\GameScore;
use App\Services\GameScoreService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    use AuthorizesRequests;
    public function __construct(
        private readonly GameScoreService $gameScoreService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GameScore::class);

        $games = $this->gameScoreService->hubData($request->user());

        return view('pages.game.index', [
            'games' => $games,
        ]);
    }

    public function tumpukWabul(Request $request): View
    {
        $this->authorize('viewAny', GameScore::class);

        $user = $request->user();
        $partner = $this->gameScoreService->partnerFor($user);

        return view('pages.game.tumpuk-wabul', [
            'bestScore' => $this->gameScoreService->bestScoreFor($user, GameScore::GAME_TUMPUK_WABUL),
            'partnerName' => $partner?->name ?? 'Pasangan',
            'partnerBest' => $this->gameScoreService->bestScoreFor($partner, GameScore::GAME_TUMPUK_WABUL),
            'scoreUrl' => route('game.scores.store'),
            'timerUrl' => route('timer.index'),
            'hubUrl' => route('game.index'),
        ]);
    }

    public function wabulRun(Request $request): View
    {
        $this->authorize('viewAny', GameScore::class);

        $user = $request->user();
        $partner = $this->gameScoreService->partnerFor($user);

        return view('pages.game.wabul-run', [
            'bestScore' => $this->gameScoreService->bestScoreFor($user, GameScore::GAME_WABUL_RUN),
            'partnerName' => $partner?->name ?? 'Pasangan',
            'partnerBest' => $this->gameScoreService->bestScoreFor($partner, GameScore::GAME_WABUL_RUN),
            'scoreUrl' => route('game.scores.store'),
            'timerUrl' => route('timer.index'),
            'hubUrl' => route('game.index'),
        ]);
    }

    public function storeScore(StoreGameScoreRequest $request): JsonResponse
    {
        $result = $this->gameScoreService->record(
            $request->user(),
            $request->string('game')->toString(),
            (int) $request->integer('score')
        );

        return response()->json($result, 201);
    }
}
