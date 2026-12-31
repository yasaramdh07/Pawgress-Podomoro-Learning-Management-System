<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class OfflineController extends Controller
{
    /**
     * Tampilkan halaman offline mandiri tanpa sesi, cookie, atau data pengguna.
     */
    public function __invoke(): Response
    {
        return response()
            ->view('pages.offline')
            ->header('Cache-Control', 'no-cache');
    }
}
