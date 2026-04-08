<?php

use App\Jobs\RefreshAccessRestrictionsCacheJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new RefreshAccessRestrictionsCacheJob)
    ->yearlyOn(1, 1, '00:00')
    ->when(fn (): bool => now()->year % 3 === 0);

Schedule::command('messaging:prune')->dailyAt('02:15');
Schedule::command('feature-toggles:sync')->weeklyOn(0, '03:20');
