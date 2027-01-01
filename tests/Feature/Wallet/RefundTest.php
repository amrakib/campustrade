<?php

use App\Enums\ListingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\WalletTransactionType;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\PaymentCallbackService;
use App\Services\RentalBookingService;

/* F20: when something paid for will not happen, the money goes back to the payer's wallet, once. */

beforeEach(function () {
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
});

/** Check the listings out as the buyer; the payment is still open. */
function checkoutOf(User $buyer, array $listings, ?string $code = null): Payment
{
    foreach ($listings as $listing) {
        (new CartItem)->forceFill(['user_id' => $buyer->id, 'listing_id' => $listing->id])->save();
    }
    $total = (int) round(array_sum(array_map(fn ($l) => (float) $l->price, $listings)) * 100);

    return app(CheckoutService::class)->start($buyer, array_map(fn ($l) => $l->id, $listings), $total, $code);
}

function gatewaySays(Payment $payment, string $outcome = 'success'): Payment
{
    return app(PaymentCallbackService::class)->handle($payment->tran_id, $outcome, ['tran_id' => $payment->tran_id, 'val_id' => 'FAKE-'.$payment->tran_id]);
}

function balanceOf(User $user): string
{
    return $user->wallet()->value('balance') ?? '0.00';
}

it('gives the buyer the money back when an order is cancelled, and tells them', function () {
    $order = orderBetween($this->buyer, $this->seller);

    app(OrderService::class)->cancel($order, $this->seller, null);

    $entry = WalletTransaction::sole();
    expect($entry->type)->toBe(WalletTransactionType::Refund)->and($entry->amount)->toBe('750.00')
        ->and(balanceOf($this->buyer))->toBe('750.00')
        ->and(balanceOf($this->seller))->toBe('0.00')
        ->and($this->buyer->notifications()->where('data->title', 'Refund of Tk 750')->count())->toBe(1);

    $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertSee('Tk 750 went back to your wallet');
    $this->actingAs($this->seller)->get(route('orders.show', $order))->assertSee("Tk 750 went back to the buyer's wallet");
});

it('refunds only what was paid when a coupon was used, split over the sellers', function () {
    Coupon::factory()->create(['code' => 'SAVE10', 'discount_type' => 'percent', 'discount_value' => 10, 'max_discount' => null, 'min_order_amount' => 0, 'usage_limit' => null]);
    $mine = Listing::factory()->create(['user_id' => $this->seller->id, 'price' => 1000]);
    $other = Listing::factory()->create(['price' => 500]);
    $payment = gatewaySays(checkoutOf($this->buyer, [$mine, $other], 'SAVE10'));
    expect($payment->amount)->toBe('1350.00');

    $order = $payment->orders->firstWhere('seller_id', $this->seller->id);
    $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertSee('Coupon')->assertSee('Tk 900');
    app(OrderService::class)->cancel($order, $this->seller, null);

    expect(balanceOf($this->buyer))->toBe('900.00'); // Tk 1,000 minus its 10%
});

it('refunds the whole payment when it arrives after the items were sold, and only once', function () {
    $lamp = Listing::factory()->create(['price' => 400]);
    $payment = checkoutOf($this->buyer, [$lamp]);
    gatewaySays($payment, 'cancel');
    $lamp->fresh()->forceFill(['status' => ListingStatus::Sold])->save();

    gatewaySays($payment);
    gatewaySays($payment); // the gateway sends its message twice

    expect(balanceOf($this->buyer))->toBe('400.00')->and(WalletTransaction::count())->toBe(1);
    $this->actingAs($this->buyer)->get(route('checkout.result', $payment->tran_id))->assertSee('The full amount is in your');
});

it('accepts a late payment that used a coupon, even when the last use is gone', function () {
    $coupon = Coupon::factory()->create(['code' => 'ONCE', 'discount_type' => 'fixed', 'discount_value' => 50, 'max_discount' => null, 'min_order_amount' => 0, 'usage_limit' => 1]);
    $lamp = Listing::factory()->create(['price' => 400]);
    $late = checkoutOf($this->buyer, [$lamp], 'ONCE');
    gatewaySays($late, 'cancel');
    expect($coupon->fresh()->used_count)->toBe(0);
    gatewaySays(checkoutOf(User::factory()->create(), [Listing::factory()->create(['price' => 400])], 'ONCE'));

    gatewaySays($late);

    expect($late->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($lamp->fresh()->status)->toBe(ListingStatus::Sold) // the same items at the same price: the order goes through
        ->and($coupon->fresh()->used_count)->toBe(1)
        ->and(balanceOf($this->buyer))->toBe('0.00');
});

// ---- Rentals -----------------------------------------------------------------------------------------------

/** A rental of Tk 200 a day for 3 days with a Tk 1,000 deposit, paid unless told otherwise. */
function paidRental(User $renter, User $owner, bool $pay = true): Rental
{
    $camera = Listing::factory()->forRent()->create(['user_id' => $owner->id, 'title' => 'DSLR camera', 'daily_rate' => 200, 'deposit_amount' => 1000]);
    $rental = app(RentalBookingService::class)->book($renter, $camera, today()->addDays(2), today()->addDays(4));
    if ($pay) {
        gatewaySays($rental->payment);
    }

    return $rental->fresh();
}

it('lets either student cancel a paid rental before pick-up, with rent and deposit back and the dates free', function (string $who) {
    $rental = paidRental($this->buyer, $this->seller);

    $this->actingAs($this->{$who})->get(route('rentals.show', $rental))->assertSee('Cancel rental');
    $this->actingAs($this->{$who})->post(route('rentals.cancel', $rental))->assertRedirect(route('rentals.show', $rental));

    expect($rental->fresh()->status)->toBe(RentalStatus::Cancelled)
        ->and(balanceOf($this->buyer))->toBe('1600.00')
        ->and(balanceOf($this->seller))->toBe('0.00');
    $this->actingAs($this->buyer)->get(route('rentals.show', $rental))->assertSee('Tk 1,600 went back to your wallet');

    app(RentalBookingService::class)->book(User::factory()->create(), $rental->listing()->sole(), today()->addDays(2), today()->addDays(4));
    expect(Rental::count())->toBe(2);
})->with(['buyer', 'seller']);

it('does not let a rental be cancelled once picked up, or by a stranger', function () {
    $rental = paidRental($this->buyer, $this->seller);
    $this->actingAs(User::factory()->create())->post(route('rentals.cancel', $rental))->assertForbidden();

    $rental->forceFill(['status' => RentalStatus::Active])->save();
    $this->actingAs($this->buyer)->post(route('rentals.cancel', $rental));

    expect($rental->fresh()->status)->toBe(RentalStatus::Active)->and(WalletTransaction::count())->toBe(0);
});

it('refunds a rental payment that arrives after the dates were released', function () {
    $rental = paidRental($this->buyer, $this->seller, pay: false);
    gatewaySays($rental->payment, 'cancel');

    gatewaySays($rental->payment);

    expect($rental->fresh()->status)->toBe(RentalStatus::Cancelled)->and(balanceOf($this->buyer))->toBe('1600.00');
});

it('frees the remaining dates when an item comes back early', function () {
    $rental = paidRental($this->buyer, $this->seller);
    $rental->forceFill(['status' => RentalStatus::Returned])->save();

    app(RentalBookingService::class)->book(User::factory()->create(), $rental->listing()->sole(), today()->addDays(3), today()->addDays(4));

    expect(Rental::count())->toBe(2);
});
