<?php

use App\Jobs\CleanExpiredTokens;
use App\Jobs\SyncRobloxAvatars;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new CleanExpiredTokens)->everyFiveMinutes();
Schedule::job(new SyncRobloxAvatars)->daily();
