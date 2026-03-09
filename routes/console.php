<?php

use App\Jobs\CleanExpiredTokens;
use App\Jobs\RefreshItemThumbnails;
use App\Jobs\SyncRobloxAvatars;
use App\Jobs\TakePortfolioSnapshots;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new CleanExpiredTokens)->everyFiveMinutes();
Schedule::job(new SyncRobloxAvatars)->daily();
Schedule::job(new TakePortfolioSnapshots)->everySixHours();
Schedule::job(new RefreshItemThumbnails)->dailyAt('03:00');
