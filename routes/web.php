<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // F6 Shopping Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // F7 Checkout (stub, replaced by PaymentController)
    Route::get('/payments/fake/{payment:tran_id}', fn () => abort(501))->name('payments.fake');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// F7 SSLCommerz callbacks (stubs, replaced by PaymentController); the gateway posts these without a session.
foreach (['success', 'fail', 'cancel', 'ipn'] as $callback) {
    Route::post("/payments/sslcommerz/{$callback}", fn () => abort(501))->name("payments.{$callback}");
}

require __DIR__.'/auth.php';
