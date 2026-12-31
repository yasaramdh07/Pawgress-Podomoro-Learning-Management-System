<?php

use App\Http\Controllers\AiChatController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FactoryResetController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\NoteTidyController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfflineController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SavingsContributionController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\SavingsItemController;
use App\Http\Controllers\SavingsPdfController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StudyNoteController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimerController;
use App\Http\Controllers\ToolController;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Support\Facades\Route;

Route::get('/offline', OfflineController::class)
    ->withoutMiddleware([
        'web',
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->name('offline');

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
    Route::post('/events/{event}/unshare', [EventController::class, 'unshare'])->name('events.unshare');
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
    Route::post('/notes/wabul-tidy-draft', [NoteTidyController::class, 'tidyDraft'])->name('notes.tidy-draft');
    Route::post('/notes', [StudyNoteController::class, 'store'])->name('notes.store');
    Route::get('/notes/{note}', [StudyNoteController::class, 'show'])->name('notes.show');
    Route::get('/notes/{note}/edit', [StudyNoteController::class, 'edit'])->name('notes.edit');
    Route::patch('/notes/{note}', [StudyNoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [StudyNoteController::class, 'destroy'])->name('notes.destroy');
    Route::post('/notes/{note}/wabul-tidy', [NoteTidyController::class, 'tidy'])->name('notes.tidy');
    Route::post('/notes/{note}/wabul-apply', [NoteTidyController::class, 'apply'])->name('notes.tidy-apply');
    Route::post('/notes/{note}/wabul-save-new', [NoteTidyController::class, 'saveAsNew'])->name('notes.tidy-save-new');
    Route::post('/notes/{note}/versions/{version}/restore', [NoteTidyController::class, 'restore'])->name('notes.versions.restore');

    Route::get('/progress', ProgressController::class)->name('progress.index');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::post('/messages/read', [MessageController::class, 'markRead'])->name('messages.read');
    Route::get('/messages/unread-count', [MessageController::class, 'unreadCount'])->name('messages.unread-count');
    Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts', [AlertController::class, 'store'])->name('alerts.store');
    Route::get('/alerts/pending', [AlertController::class, 'pending'])->name('alerts.pending');
    Route::post('/alerts/{alert}/reply', [AlertController::class, 'reply'])->name('alerts.reply');

    Route::get('/wabul', [AiChatController::class, 'index'])->name('ai.index');
    Route::post('/wabul/ask', [AiChatController::class, 'ask'])->name('ai.ask');
    Route::post('/wabul/weekly-analysis', [AiChatController::class, 'weeklyAnalysis'])->name('ai.weekly-analysis');
    Route::delete('/wabul/history', [AiChatController::class, 'destroyHistory'])->name('ai.destroy-history');

    Route::get('/music', [MusicController::class, 'index'])->name('music.index');
    Route::get('/music/tracks', [MusicController::class, 'tracksJson'])->name('music.tracks');
    Route::post('/music', [MusicController::class, 'store'])->name('music.store');
    Route::patch('/music/{track}', [MusicController::class, 'update'])->name('music.update');
    Route::post('/music/{track}/move', [MusicController::class, 'move'])->name('music.move');
    Route::delete('/music/{track}', [MusicController::class, 'destroy'])->name('music.destroy');

    Route::get('/game', [GameController::class, 'index'])->name('game.index');
    Route::get('/game/tumpuk-wabul', [GameController::class, 'tumpukWabul'])->name('game.tumpuk-wabul');
    Route::get('/game/wabul-run', [GameController::class, 'wabulRun'])->name('game.wabul-run');
    Route::post('/game/scores', [GameController::class, 'storeScore'])->name('game.scores.store');

    Route::get('/savings', [SavingsController::class, 'index'])->name('savings.index');
    Route::get('/savings/create', [SavingsController::class, 'create'])->name('savings.create');
    Route::post('/savings', [SavingsController::class, 'store'])->name('savings.store');
    Route::get('/savings/{goal}', [SavingsController::class, 'show'])->name('savings.show');
    Route::get('/savings/{goal}/edit', [SavingsController::class, 'edit'])->name('savings.edit');
    Route::patch('/savings/{goal}', [SavingsController::class, 'update'])->name('savings.update');
    Route::delete('/savings/{goal}', [SavingsController::class, 'destroy'])->name('savings.destroy');
    Route::post('/savings/{goalId}/restore', [SavingsController::class, 'restore'])->whereNumber('goalId')->name('savings.restore');
    Route::post('/savings/{goal}/archive', [SavingsController::class, 'archive'])->name('savings.archive');
    Route::post('/savings/{goal}/unarchive', [SavingsController::class, 'unarchive'])->name('savings.unarchive');
    Route::post('/savings/{goal}/sync-agenda', [SavingsController::class, 'syncAgenda'])->name('savings.sync-agenda');

    Route::post('/savings/{goal}/items', [SavingsItemController::class, 'store'])->name('savings.items.store');
    Route::patch('/savings/{goal}/items/{item}', [SavingsItemController::class, 'update'])->name('savings.items.update');
    Route::delete('/savings/{goal}/items/{item}', [SavingsItemController::class, 'destroy'])->name('savings.items.destroy');
    Route::post('/savings/{goal}/items/{itemId}/restore', [SavingsItemController::class, 'restore'])->whereNumber('itemId')->name('savings.items.restore');

    Route::post('/savings/{goal}/contributions', [SavingsContributionController::class, 'store'])->name('savings.contributions.store');
    Route::patch('/savings/{goal}/contributions/{contribution}', [SavingsContributionController::class, 'update'])->name('savings.contributions.update');
    Route::delete('/savings/{goal}/contributions/{contribution}', [SavingsContributionController::class, 'destroy'])->name('savings.contributions.destroy');
    Route::post('/savings/{goal}/contributions/{contributionId}/restore', [SavingsContributionController::class, 'restore'])->whereNumber('contributionId')->name('savings.contributions.restore');

    Route::get('/celengan/{goal}/export.pdf', [SavingsPdfController::class, 'export'])
        ->middleware('throttle:savings-pdf')
        ->name('savings.export-pdf');

    Route::get('/alat', [ToolController::class, 'index'])->name('tools.index');
    Route::get('/alat/gabung-pdf', [ToolController::class, 'mergePdf'])->name('tools.merge-pdf');
    Route::get('/alat/gambar-ke-pdf', [ToolController::class, 'imageToPdf'])->name('tools.image-to-pdf');
    Route::get('/alat/pisah-pdf', [ToolController::class, 'splitPdf'])->name('tools.split-pdf');
    Route::get('/alat/atur-halaman', [ToolController::class, 'organizePdf'])->name('tools.organize-pdf');
    Route::get('/alat/pdf-ke-gambar', [ToolController::class, 'pdfToImage'])->name('tools.pdf-to-image');
    Route::get('/alat/gambar', [ToolController::class, 'imageTools'])->name('tools.image-tools');
    Route::get('/alat/kompres-dokumen', [ToolController::class, 'compressDoc'])->name('tools.compress-doc');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.index');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('/notifikasi/pengaturan', [NotificationController::class, 'updateSettings'])
        ->middleware('throttle:push-settings')
        ->name('notifications.settings.update');

    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:push-subscribe')
        ->name('push.subscriptions.store');
    Route::delete('/push/subscriptions/{subscription}', [PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:push-subscribe')
        ->name('push.subscriptions.destroy');
    Route::post('/push/test', [PushSubscriptionController::class, 'test'])
        ->middleware('throttle:push-test')
        ->name('push.test');

    Route::middleware(EnsureOwner::class)->group(function () {
        Route::get('/factory-reset', [FactoryResetController::class, 'edit'])->name('factory-reset.edit');
        Route::post('/factory-reset', [FactoryResetController::class, 'destroy'])->name('factory-reset.destroy');
    });
});

if (app()->isLocal()) {
    Route::view('/styleguide', 'styleguide')->name('styleguide');
    Route::view('/styleguide/guest', 'styleguide-guest')->name('styleguide.guest');
}
