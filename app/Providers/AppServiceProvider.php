<?php

namespace App\Providers;

use App\Events\FocusSessionFinished;
use App\Events\TaskCompleted;
use App\Listeners\HandleFocusSessionFinished;
use App\Listeners\HandleTaskCompleted;
use App\Services\AlertService;
use App\Services\MessageService;
use App\Services\StatsService;
use App\Services\StreakService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(TaskCompleted::class, HandleTaskCompleted::class);
        Event::listen(FocusSessionFinished::class, HandleFocusSessionFinished::class);

        View::composer('components.layouts.app', function ($view): void {
            $user = Auth::user();
            if (! $user) {
                $view->with('headerStats', null);
                $view->with('unreadMessages', 0);
                $view->with('pendingAlerts', []);
                $view->with('hasUnseenAlertReplies', false);

                return;
            }

            $streak = app(StreakService::class)->statusFor($user);
            $level = app(StatsService::class)->levelProgress($user);
            $unread = app(MessageService::class)->unreadCountFor($user);
            $alertService = app(AlertService::class);
            $pendingAlerts = $alertService->claimPending($user);
            $hasUnseenReplies = $alertService->hasUnseenReplies($user);

            $view->with('headerStats', [
                'streak' => $streak['current'],
                'level' => $level['level'],
                'xp' => $level['total_xp'],
            ]);
            $view->with('unreadMessages', $unread);
            $view->with('pendingAlerts', $pendingAlerts);
            $view->with('hasUnseenAlertReplies', $hasUnseenReplies);
        });

        View::composer('partials.send-alert-modal', function ($view): void {
            $user = Auth::user();
            if (! $user) {
                $view->with('alertPartner', null);
                $view->with('alertLinkableTasks', collect());

                return;
            }

            $alertService = app(AlertService::class);
            $view->with('alertPartner', $alertService->workspacePartner($user));
            $view->with('alertLinkableTasks', $alertService->linkableTasksFor($user));
        });
    }
}
