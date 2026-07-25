<?php

declare(strict_types=1);

use App\Jobs\DetectOverdueBorrowingsJob;
use App\Jobs\ExpireReservationsJob;
use App\Jobs\SendDueSoonRemindersJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new DetectOverdueBorrowingsJob)->daily()->withoutOverlapping();
Schedule::job(new SendDueSoonRemindersJob)->daily()->withoutOverlapping();
Schedule::job(new ExpireReservationsJob)->hourly()->withoutOverlapping();
Schedule::command('activitylog:clean')->daily();
