<?php

namespace App\Providers;

use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\Report;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Observers\ListingWishlistObserver;
use App\Services\CouponService;
use App\Services\NavCounts;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SslcommerzGateway;
use App\Services\RentalBookingService;
use App\Services\ServiceBookingService;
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
            'payment' => Payment::class, // F20: the source of a refund
            'rental' => Rental::class,
            'service_booking' => ServiceBooking::class,
            'report' => Report::class,
            'payout_request' => PayoutRequest::class,
        ]);

        // The navbar counts (cart, orders, offers, wanted, renew, messages, notifications) on every public page; live updates resend them.
        View::composer('layouts.site', function ($view) {
            $user = auth()->user();
            $nav = $user ? app(NavCounts::class)->for($user) : ['cart' => 0, 'orders' => 0, 'offers' => 0, 'wanted' => 0, 'renew' => 0, 'messages' => 0, 'notifications' => 0, 'admin' => 0];
            $view->with(['nav' => $nav, 'cartCount' => $nav['cart']]);
        });

        // F11: a rental follows its payment (paid = confirmed; failed, cancelled or expired = dates freed).
        Payment::updated(fn (Payment $payment) => app(RentalBookingService::class)->syncPayment($payment));

        // F13: a service booking follows its payment the same way (paid = confirmed; otherwise the slot is freed).
        Payment::updated(fn (Payment $payment) => app(ServiceBookingService::class)->syncPayment($payment));

        // F15: a coupon use is given back when its payment fails, is cancelled or expires.
        Payment::updated(fn (Payment $payment) => app(CouponService::class)->syncPayment($payment));

        // F14: students who saved a listing hear about a price drop or a sale, wherever the listing is changed.
        Listing::observe(ListingWishlistObserver::class);

        // Catch N+1 queries and silently dropped attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
