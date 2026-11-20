<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FakeGatewayController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProfileController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', LandingController::class)->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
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
