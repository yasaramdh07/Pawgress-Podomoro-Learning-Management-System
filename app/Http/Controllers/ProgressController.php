<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressController extends Controller
{
    public function __invoke(Request $request, StatsService $statsService): View
    {
        return view('pages.progress.index', [
            'progress' => $statsService->pairProgress($request->user()),
        ]);
    }
}
