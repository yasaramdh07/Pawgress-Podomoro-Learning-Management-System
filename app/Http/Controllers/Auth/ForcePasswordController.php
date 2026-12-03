<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForcePasswordRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForcePasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()?->must_change_password) {
            return redirect()->route('home');
        }

        return view('auth.force-password');
    }

    public function update(ForcePasswordRequest $request, AuthService $authService): RedirectResponse
    {
        $authService->forceChangePassword(
            user: $request->user(),
            newPassword: $request->validated('password'),
        );

        return redirect()->route('home')->with('status', 'Password baru disimpan. Selamat datang!');
    }
}
