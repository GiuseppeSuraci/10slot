<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

app()->booted(function () {
    $schedule = app(Schedule::class);

    $schedule->command('tenlotto:orchestrate-cycle')->everyFifteenMinutes();
    $schedule->command('tenlotto:evaluate-candidates')->hourly();
    $schedule->command('tenlotto:review-shadow-runs')->hourlyAt(15);
    $schedule->command('tenlotto:analyze-active-drift')->hourlyAt(30);
    $schedule->command('tenlotto:official-incremental-sync')->everyTwoMinutes();
    $schedule->command('tenlotto:official-historical-backfill')->dailyAt('04:20');
    $schedule->command('tenlotto:source-health-check')->hourlyAt(10);
    $schedule->command('tenlotto:gap-backfill-review')->hourlyAt(45);
    $schedule->command('tenlotto:housekeeping')->dailyAt('03:30');
});
