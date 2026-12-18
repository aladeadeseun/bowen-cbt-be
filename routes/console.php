<?php

use App\Models\ActivityLog;
use App\Services\BackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatic backups: checks every minute and runs one when the schedule in Backup & Restore is due.
// Requires the server cron entry: * * * * * php /path/to/artisan schedule:run
Schedule::call(fn () => app(BackupService::class)->runScheduledIfDue())
    ->everyMinute()
    ->name('scheduled-backup')
    ->withoutOverlapping();

// Activity log retention: removes entries older than ACTIVITY_LOG_RETENTION_DAYS (default 365).
Schedule::command('model:prune', ['--model' => [ActivityLog::class]])->daily();
