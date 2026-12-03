<?php

use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StudyNoteController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimerController;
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

    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/{schedule}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
    Route::patch('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::patch('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    Route::get('/timer', [TimerController::class, 'index'])->name('timer.index');
    Route::get('/timer/state', [TimerController::class, 'state'])->name('timer.state');
    Route::post('/timer/start', [TimerController::class, 'start'])->name('timer.start');
    Route::post('/timer/pause', [TimerController::class, 'pause'])->name('timer.pause');
    Route::post('/timer/resume', [TimerController::class, 'resume'])->name('timer.resume');
    Route::post('/timer/advance', [TimerController::class, 'advance'])->name('timer.advance');
    Route::post('/timer/skip', [TimerController::class, 'skip'])->name('timer.skip');
    Route::post('/timer/stop', [TimerController::class, 'stop'])->name('timer.stop');

    Route::get('/notes', [StudyNoteController::class, 'index'])->name('notes.index');
    Route::get('/notes/create', [StudyNoteController::class, 'create'])->name('notes.create');
    Route::post('/notes', [StudyNoteController::class, 'store'])->name('notes.store');
    Route::get('/notes/{note}', [StudyNoteController::class, 'show'])->name('notes.show');
    Route::get('/notes/{note}/edit', [StudyNoteController::class, 'edit'])->name('notes.edit');
    Route::patch('/notes/{note}', [StudyNoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [StudyNoteController::class, 'destroy'])->name('notes.destroy');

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
