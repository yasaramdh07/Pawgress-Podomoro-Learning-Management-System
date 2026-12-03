<?php

namespace App\Http\Controllers;

use App\Http\Requests\FactoryResetRequest;
use App\Services\FactoryResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FactoryResetController extends Controller
{
    public function edit(): View
    {
        return view('pages.factory-reset');
    }

    public function destroy(FactoryResetRequest $request, FactoryResetService $service): RedirectResponse
    {
        $service->execute(
            owner: $request->user(),
            pin: (string) $request->validated('pin'),
            password: (string) $request->validated('password'),
            confirmation: (string) $request->validated('confirmation'),
        );

        return redirect()
            ->route('home')
            ->with('status', 'Semua data aktivitas telah dihapus. Backup tersimpan.');
    }
}
