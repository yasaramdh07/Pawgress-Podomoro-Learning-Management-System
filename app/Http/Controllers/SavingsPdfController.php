<?php

namespace App\Http\Controllers;

use App\Models\SavingsGoal;
use App\Services\Savings\SavingsPdfExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Throwable;

class SavingsPdfController extends Controller
{
    public function export(
        Request $request,
        SavingsGoal $goal,
        SavingsPdfExporter $pdfExporter,
    ): Response|RedirectResponse|JsonResponse {
        Gate::authorize('view', $goal);

        try {
            $filename = $pdfExporter->filenameFor($goal);
            $bytes = $pdfExporter->render($goal);
        } catch (Throwable $e) {
            Log::error('Savings PDF export failed.', [
                'goal_id' => (int) $goal->getKey(),
                'user_id' => (int) $request->user()->getKey(),
                'exception' => $e::class,
            ]);

            $errorMessage = 'PDF gagal dibuat. Coba lagi sebentar lagi.';

            if ($request->header('X-Px-Pdf-Fetch') === '1' || $request->expectsJson()) {
                return response()->json(['message' => $errorMessage], 500);
            }

            return redirect()
                ->route('savings.show', $goal)
                ->with('status_variant', 'danger')
                ->with('status', $errorMessage);
        }

        return new Response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $filename, $filename),
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
