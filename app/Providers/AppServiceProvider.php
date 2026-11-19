<?php

namespace App\Providers;

use App\Models\Listing;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\Report;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Short, stable names in polymorphic columns (reviews.reviewable_type = 'order', …).
        Relation::enforceMorphMap([
            'user' => User::class,
            'listing' => Listing::class,
            'order' => Order::class,
            'rental' => Rental::class,
            'service_booking' => ServiceBooking::class,
            'report' => Report::class,
            'payout_request' => PayoutRequest::class,
        ]);

        // Catch N+1 queries and silently dropped attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
