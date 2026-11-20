<?php

use App\Services\CheckoutService;
use App\Services\OrderService;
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

Artisan::command('orders:auto-complete', function (OrderService $orders) {
    $this->info('Completed '.$orders->autoComplete().' order(s).');
})->purpose('Complete handed-over orders the buyer has not confirmed within 24 hours');

Schedule::command('orders:auto-complete')->everyTenMinutes()->withoutOverlapping();
