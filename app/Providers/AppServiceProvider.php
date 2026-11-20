<?php

namespace App\Providers;

use App\Models\Listing;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\Report;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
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

        // F6: the navbar cart count on every public page.
        View::composer('layouts.site', function ($view) {
            $user = auth()->user();
            $view->with('cartCount', $user ? app(CartService::class)->count($user) : 0);
        });

        // Catch N+1 queries and silently dropped attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
