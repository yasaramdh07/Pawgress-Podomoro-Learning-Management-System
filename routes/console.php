<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pawgress:notify-due')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('pawgress:prune-notifications')
    ->dailyAt('03:10');
