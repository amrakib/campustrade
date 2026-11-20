<?php

use App\Services\CheckoutService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('checkout:release-expired', function (CheckoutService $checkout) {
    $this->info('Released '.$checkout->releaseExpired().' expired checkout(s).');
})->purpose('Cancel unpaid checkouts past their hold and free their items');

Schedule::command('checkout:release-expired')->everyMinute()->withoutOverlapping();
