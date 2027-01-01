<?php

use App\Services\CheckoutService;
use App\Services\ListingService;
use App\Services\OfferService;
use App\Services\OrderService;
use App\Services\RentalBookingService;
use App\Services\ServiceBookingService;
use App\Services\WantedRequestService;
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

Artisan::command('wanted:expire', function (WantedRequestService $wanted) {
    $this->info('Expired '.$wanted->expireOld().' wanted request(s).');
})->purpose('Close wanted requests that are past their 30 days (F3)');

Schedule::command('wanted:expire')->hourly()->withoutOverlapping();

Artisan::command('offers:expire', function (OfferService $offers) {
    $this->info('Expired '.$offers->expireDue().' offer(s).');
})->purpose('Close offers nobody answered or used within 48 hours (F9)');

Schedule::command('offers:expire')->everyTenMinutes()->withoutOverlapping();

Artisan::command('listings:expire', function (ListingService $listings) {
    $expired = $listings->expireOld();
    $this->info("Expired {$expired} listing(s); reminded {$listings->remindExpiring()} seller(s).");
})->purpose('Take listings off the board after 30 days and remind sellers 3 days before (F4)');

Schedule::command('listings:expire')->hourly()->withoutOverlapping();

Artisan::command('rentals:release-unpaid', function (RentalBookingService $rentals) {
    $this->info('Released '.$rentals->releaseExpired().' unpaid rental booking(s).');
})->purpose('Cancel rental bookings not paid within the hold and free their dates (F11)');

Schedule::command('rentals:release-unpaid')->everyMinute()->withoutOverlapping();

Artisan::command('services:release-unpaid', function (ServiceBookingService $bookings) {
    $this->info('Released '.$bookings->releaseExpired().' unpaid service booking(s).');
})->purpose('Cancel service bookings not paid within the hold and free their slots (F13)');

Schedule::command('services:release-unpaid')->everyMinute()->withoutOverlapping();
