<?php

use App\Http\Controllers\Admin\ActionLogController as AdminActionLogController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\FakeGatewayController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingActionController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingQuestionController;
use App\Http\Controllers\MeetupController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RentalActionController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\ServiceBookingController;
use App\Http\Controllers\ServiceSlotController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WantedRequestController;
use App\Http\Controllers\WishlistController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', LandingController::class)->name('home');

// F1: a listing's page is public (guests may browse); hidden statuses 404 for everyone but the owner.
Route::get('/listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('listings.show');

// F18: a seller's public page with their trust score and reviews.
Route::get('/sellers/{user}', [SellerController::class, 'show'])->whereNumber('user')->name('sellers.show');

// Where sign-in, sign-up and email verification lead: the board, where the student's own navbar takes over.
Route::redirect('/dashboard', '/')->middleware(['auth', 'verified'])->name('dashboard');

// Trading needs a verified university email: only a real student can open the link we send there.
// In feature order (F1 to F21); the numbers are the ones in docs/SRS.md.
Route::middleware(['auth', 'verified'])->group(function () {
    // F1 Listing management
    Route::get('/my-listings', [ListingController::class, 'mine'])->name('listings.mine');
    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->whereNumber('listing')->name('listings.edit');
    Route::put('/listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->name('listings.update');
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->whereNumber('listing')->name('listings.destroy');
    Route::post('/listings/{listing}/withdraw', [ListingActionController::class, 'withdraw'])->whereNumber('listing')->name('listings.withdraw');
    Route::post('/listings/{listing}/republish', [ListingActionController::class, 'republish'])->whereNumber('listing')->name('listings.republish');
    Route::post('/listings/{listing}/renew', [ListingActionController::class, 'renew'])->whereNumber('listing')->name('listings.renew');
    Route::post('/listings/{listing}/mark-sold', [ListingActionController::class, 'markSold'])->whereNumber('listing')->name('listings.mark-sold');

    // F3 Wanted requests
    Route::get('/wanted', [WantedRequestController::class, 'index'])->name('wanted.index');
    Route::post('/wanted', [WantedRequestController::class, 'store'])->name('wanted.store');
    Route::post('/wanted/{wantedRequest}/close', [WantedRequestController::class, 'close'])->whereNumber('wantedRequest')->name('wanted.close');

    // F5 Recommendations
    Route::get('/for-you', RecommendationController::class)->name('recommendations');

    // F6 Shopping Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // F7 Checkout
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/{payment:tran_id}', [CheckoutController::class, 'result'])->middleware('can:view,payment')->name('checkout.result');
    Route::get('/payments/fake/{payment:tran_id}', [FakeGatewayController::class, 'show'])->middleware('can:view,payment')->name('payments.fake');

    // F8 Order tracking
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order:number}/confirm', [OrderActionController::class, 'confirm'])->name('orders.confirm');
    Route::post('/orders/{order:number}/hand-over', [OrderActionController::class, 'handOver'])->name('orders.hand-over');
    Route::post('/orders/{order:number}/cancel', [OrderActionController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order:number}/complete', [OrderActionController::class, 'complete'])->name('orders.complete');

    // F9 Offers and negotiation
    Route::get('/offers', [OfferController::class, 'index'])->name('offers.index');
    Route::post('/listings/{listing}/offers', [OfferController::class, 'store'])->whereNumber('listing')->middleware('throttle:10,1')->name('offers.store');
    Route::post('/offers/{offer}/accept', [OfferController::class, 'accept'])->whereNumber('offer')->name('offers.accept');
    Route::post('/offers/{offer}/reject', [OfferController::class, 'reject'])->whereNumber('offer')->name('offers.reject');
    Route::post('/offers/{offer}/counter', [OfferController::class, 'counter'])->whereNumber('offer')->name('offers.counter');
    Route::post('/offers/{offer}/withdraw', [OfferController::class, 'withdraw'])->whereNumber('offer')->name('offers.withdraw');

    // F10 Meetup
    Route::put('/orders/{order:number}/meetup', [MeetupController::class, 'propose'])->name('orders.meetup.propose');
    Route::post('/orders/{order:number}/meetup/agree', [MeetupController::class, 'agree'])->name('orders.meetup.agree');

    // F11 Rental booking: pick dates, pay rent + deposit, see your rentals (renting and lending).
    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/{rental}', [RentalController::class, 'show'])->whereNumber('rental')->name('rentals.show');
    Route::get('/listings/{listing}/rent', [RentalController::class, 'create'])->whereNumber('listing')->name('rentals.create');
    Route::post('/listings/{listing}/rent', [RentalController::class, 'store'])->whereNumber('listing')->middleware('throttle:10,1')->name('rentals.store');

    // F11/F12 Rental steps: either student cancels before pick-up; the owner hands the item over, then checks it back in and settles the deposit.
    Route::post('/rentals/{rental}/pick-up', [RentalActionController::class, 'pickUp'])->whereNumber('rental')->name('rentals.pick-up');
    Route::post('/rentals/{rental}/cancel', [RentalActionController::class, 'cancel'])->whereNumber('rental')->name('rentals.cancel');
    Route::post('/rentals/{rental}/return', [RentalActionController::class, 'settle'])->whereNumber('rental')->name('rentals.return');

    // F13 Service slots: the provider publishes weekly slots on a service listing.
    Route::get('/listings/{listing}/slots', [ServiceSlotController::class, 'index'])->whereNumber('listing')->name('service-slots.index');
    Route::post('/listings/{listing}/slots', [ServiceSlotController::class, 'store'])->whereNumber('listing')->name('service-slots.store');
    Route::delete('/service-slots/{slot}', [ServiceSlotController::class, 'destroy'])->whereNumber('slot')->name('service-slots.destroy');

    // F13 Service bookings: a student books one slot, joins the video room, or cancels (not within 2 hours).
    Route::get('/service-bookings', [ServiceBookingController::class, 'index'])->name('service-bookings.index');
    Route::get('/service-bookings/{booking}', [ServiceBookingController::class, 'show'])->whereNumber('booking')->name('service-bookings.show');
    Route::get('/service-bookings/{booking}/room', [ServiceBookingController::class, 'room'])->whereNumber('booking')->name('service-bookings.room');
    Route::post('/service-bookings/{booking}/cancel', [ServiceBookingController::class, 'cancel'])->whereNumber('booking')->name('service-bookings.cancel');
    Route::post('/service-bookings/{booking}/finish', [ServiceBookingController::class, 'finish'])->whereNumber('booking')->name('service-bookings.finish');
    Route::get('/listings/{listing}/book', [ServiceBookingController::class, 'create'])->whereNumber('listing')->name('service-bookings.create');
    Route::post('/listings/{listing}/book', [ServiceBookingController::class, 'store'])->whereNumber('listing')->middleware('throttle:10,1')->name('service-bookings.store');

    // F14 Wishlist: save listings; a price drop or a sale of a saved one arrives as a notification.
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/listings/{listing}/wishlist', [WishlistController::class, 'store'])->whereNumber('listing')->middleware('throttle:30,1')->name('wishlist.store');
    Route::delete('/listings/{listing}/wishlist', [WishlistController::class, 'destroy'])->whereNumber('listing')->name('wishlist.destroy');

    // F16 Messaging: one thread per listing and buyer; only its two students can open it.
    Route::get('/messages', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/listings/{listing}/conversation', [ConversationController::class, 'start'])->whereNumber('listing')->middleware('throttle:20,1')->name('conversations.start');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation')->name('conversations.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->whereNumber('conversation')->middleware('throttle:30,1')->name('messages.store');

    // F17 Notification centre
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');

    // F18 Reviews: one per completed order, returned rental or completed session, by whoever paid.
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/orders/{order:number}/review', [ReviewController::class, 'store'])->name('orders.review');
        Route::post('/rentals/{rental}/review', [ReviewController::class, 'storeRental'])->whereNumber('rental')->name('rentals.review');
        Route::post('/service-bookings/{booking}/review', [ReviewController::class, 'storeBooking'])->whereNumber('booking')->name('service-bookings.review');
    });

    // F19 Reports: a student reports a listing or another student.
    Route::get('/report', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/report', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');

    // F20 Seller wallet and payout requests.
    Route::get('/wallet', [WalletController::class, 'show'])->name('wallet.show');
    Route::post('/wallet/payouts', [WalletController::class, 'storePayout'])->middleware('throttle:10,1')->name('wallet.payouts.store');

    // F21 Listing questions (public Q&A)
    Route::post('/listings/{listing}/questions', [ListingQuestionController::class, 'store'])->whereNumber('listing')->middleware('throttle:10,1')->name('questions.store');
    Route::put('/questions/{question}/answer', [ListingQuestionController::class, 'answer'])->whereNumber('question')->name('questions.answer');
    Route::delete('/questions/{question}', [ListingQuestionController::class, 'destroy'])->whereNumber('question')->name('questions.destroy');
});

// Admin (controllers in app/Http/Controllers/Admin, pages in resources/views/admin). Admin accounts only.
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.reports.index'))->name('home');

    // F19 Moderation
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [AdminReportController::class, 'show'])->whereNumber('report')->name('reports.show');
    Route::post('/reports/{report}/resolve', [AdminReportController::class, 'resolve'])->whereNumber('report')->name('reports.resolve');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/unsuspend', [AdminUserController::class, 'unsuspend'])->whereNumber('user')->name('users.unsuspend');

    // F15 Coupons (students type a code at checkout, F7)
    Route::get('/coupons', [AdminCouponController::class, 'index'])->name('coupons.index');
    Route::get('/coupons/create', [AdminCouponController::class, 'create'])->name('coupons.create');
    Route::post('/coupons', [AdminCouponController::class, 'store'])->name('coupons.store');
    Route::get('/coupons/{coupon}/edit', [AdminCouponController::class, 'edit'])->whereNumber('coupon')->name('coupons.edit');
    Route::put('/coupons/{coupon}', [AdminCouponController::class, 'update'])->whereNumber('coupon')->name('coupons.update');
    Route::post('/coupons/{coupon}/toggle', [AdminCouponController::class, 'toggle'])->whereNumber('coupon')->name('coupons.toggle');

    // F20 Payouts
    Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{payoutRequest}/approve', [AdminPayoutController::class, 'approve'])->whereNumber('payoutRequest')->name('payouts.approve');
    Route::post('/payouts/{payoutRequest}/reject', [AdminPayoutController::class, 'reject'])->whereNumber('payoutRequest')->name('payouts.reject');

    // Every admin action, F19 and F20
    Route::get('/log', [AdminActionLogController::class, 'index'])->name('log.index');
});

// The profile works before verifying, so a mistyped address can be fixed.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// F7 SSLCommerz callbacks: the gateway posts these without our session, CSRF token or cookies.
Route::prefix('payments/sslcommerz')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, EncryptCookies::class, AddQueuedCookiesToResponse::class])
    ->group(function () {
        foreach (['success', 'fail', 'cancel', 'ipn'] as $callback) {
            Route::post($callback, [PaymentCallbackController::class, $callback])->name("payments.{$callback}");
        }
    });

require __DIR__.'/auth.php';
