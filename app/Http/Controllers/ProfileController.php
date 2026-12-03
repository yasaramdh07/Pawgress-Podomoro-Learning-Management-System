<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('pages.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profileService): RedirectResponse
    {
        $profileService->updateProfile(
            user: $request->user(),
            name: $request->validated('name'),
            username: $request->validated('username'),
        );

        return redirect()->route('profile.index')->with('status', 'Profil disimpan.');
    }

    public function updatePassword(UpdatePasswordRequest $request, ProfileService $profileService): RedirectResponse
    {
        $profileService->updatePassword(
            user: $request->user(),
            newPassword: $request->validated('password'),
        );

        return redirect()->route('profile.index')->with('status', 'Password diperbarui.');
    }

    public function updateAvatar(UpdateAvatarRequest $request, ProfileService $profileService): RedirectResponse
    {
        try {
            $profileService->updateAvatar(
                user: $request->user(),
                file: $request->file('avatar'),
            );
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('profile.index')
                ->withErrors(['avatar' => $exception->getMessage()]);
        }

        return redirect()->route('profile.index')->with('status', 'Foto profil diperbarui.');
    }
}
