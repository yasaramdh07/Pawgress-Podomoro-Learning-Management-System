<?php

use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/change-password', [ForcePasswordController::class, 'edit'])->name('password.force');
    Route::post('/change-password', [ForcePasswordController::class, 'update'])->name('password.force.update');
});

Route::middleware(['auth', EnsurePasswordChanged::class])->group(function () {
    Route::view('/', 'pages.empty', [
        'title' => 'Hari ini',
        'mood' => 'happy',
        'message' => 'Selamat datang di Pawgress! Ruang belajar berdua sudah siap.',
    ])->name('home');

    Route::view('/tasks', 'pages.empty', [
        'title' => 'Tugas',
        'mood' => 'happy',
        'message' => 'Belum ada tugas. Daftar tugas dengan opsi privat akan hadir di task berikutnya.',
    ])->name('tasks.index');

    Route::view('/schedules', 'pages.empty', [
        'title' => 'Jadwal & Agenda',
        'mood' => 'focus',
        'message' => 'Belum ada jadwal rutin atau agenda.',
    ])->name('schedules.index');

    Route::view('/timer', 'pages.empty', [
        'title' => 'Timer Fokus',
        'mood' => 'focus',
        'message' => 'Timer fokus berbasis server akan hadir di sini.',
    ])->name('timer.index');

    Route::view('/notes', 'pages.empty', [
        'title' => 'Catatan Belajar',
        'mood' => 'sleepy',
        'message' => 'Belum ada catatan belajar.',
    ])->name('notes.index');

    Route::view('/progress', 'pages.empty', [
        'title' => 'Progres Berdua',
        'mood' => 'excited',
        'message' => 'Streak, XP, dan progres berdua akan tampil di sini.',
    ])->name('progress.index');

    Route::view('/messages', 'pages.empty', [
        'title' => 'Pesan',
        'mood' => 'happy',
        'message' => 'Belum ada pesan. Kotak dialog RPG akan tampil di sini.',
    ])->name('messages.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.index');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
});

if (app()->isLocal()) {
    Route::view('/styleguide', 'styleguide')->name('styleguide');
    Route::view('/styleguide/guest', 'styleguide-guest')->name('styleguide.guest');
}
