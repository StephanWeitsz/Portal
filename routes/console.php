<?php

use App\Services\HouseholdAccess;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => HouseholdAccess::processDue())->name('end-tenancies')->everyMinute()->withoutOverlapping();

Schedule::command('telescope:prune --hours=24')->hourly()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
