<?php

namespace App\Providers;

use App\Enums\ListingStatus;
use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\Offer;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\Report;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Notifications\ListingExpiringSoon;
use App\Notifications\WantedListingPosted;
use App\Services\CartService;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SslcommerzGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn () => match ($driver = config('services.sslcommerz.driver')) {
            'sslcommerz' => new SslcommerzGateway,
            'fake' => $this->app->isProduction()
                ? throw new InvalidArgumentException('The fake payment driver cannot be used in production.')
                : new FakeGateway,
            default => throw new InvalidArgumentException("Unknown payment gateway driver [{$driver}]."),
        });
    }

    public function boot(): void
    {
        // Short, stable names in polymorphic columns (reviews.reviewable_type = 'order', …).
        Relation::enforceMorphMap([
            'user' => User::class,
            'listing' => Listing::class,
            'listing_question' => ListingQuestion::class, // F21: reportable (F19), notifiable subject (F17)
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
            // F3: listings matching my wanted requests that I haven't looked at yet.
            // F4: reminders that one of my listings is about to expire.
            $view->with('renewCount', $user ? $user->unreadNotifications()->where('type', ListingExpiringSoon::class)->count() : 0);
            $view->with('wantedCount', $user ? $user->unreadNotifications()->where('type', WantedListingPosted::class)->count() : 0);
            // F9: offers waiting on me: pending offers on my listings, and counters on my offers.
            $view->with('offersWaiting', $user ? Offer::query()->where('expires_at', '>', now())->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', OfferStatus::Pending)->whereHas('listing', fn ($l) => $l->where('user_id', $user->id)->where('status', ListingStatus::Active)))
                ->orWhere(fn ($q) => $q->where('status', OfferStatus::Countered)->where('buyer_id', $user->id)))->count() : 0);
            // F8: orders waiting on me: new paid orders to confirm (seller), handed-over ones to confirm receipt (buyer).
            $view->with('ordersWaiting', $user ? Order::query()
                ->where(fn ($q) => $q->where('seller_id', $user->id)->where('status', OrderStatus::Placed))
                ->orWhere(fn ($q) => $q->where('buyer_id', $user->id)->where('status', OrderStatus::HandedOver))->count() : 0);
        });

        // Catch N+1 queries and silently dropped attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
