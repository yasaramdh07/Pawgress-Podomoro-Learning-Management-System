<?php

use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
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
    Route::get('/', DashboardController::class)->name('home');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');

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
