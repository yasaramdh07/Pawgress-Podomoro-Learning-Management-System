<?php

namespace App\Http\Controllers;

use App\Services\DashboardData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardData $dashboardData): View
    {
        return view('pages.home', [
            'dashboard' => $dashboardData->forUser($request->user()),
        ]);
    }
}
