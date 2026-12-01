<?php

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;

/* F9: an accepted offer is the buyer's price in the cart and at checkout, and is used once the order is paid. */

beforeEach(function () {
    $this->listing = Listing::factory()->create(['price' => 1500]);
    $this->buyer = User::factory()->create();
    $this->buyer->cartItems()->create(['listing_id' => $this->listing->id]);
    $this->offer = Offer::factory()->countered()->create([
        'listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200, 'counter_amount' => 1400,
    ]);
    $this->offer->forceFill(['status' => 'accepted', 'expires_at' => now()->addHours(48)])->save();
});

it('charges the agreed price in the cart', function () {
    expect(app(CartService::class)->summary($this->buyer)->total)->toBe(140000);
});

it('charges the lower listing price if the seller dropped it below the agreed one', function () {
    $this->listing->forceFill(['price' => 1300])->save();

    expect(app(CartService::class)->summary($this->buyer)->total)->toBe(130000);
});

it('ignores an accepted offer once its 48 hours are up', function () {
    $this->travel(49)->hours();

    expect(app(CartService::class)->summary($this->buyer)->total)->toBe(150000);
});

it('checks out at the agreed price and records the offer on the order item', function () {
    $payment = app(CheckoutService::class)->start($this->buyer, [$this->listing->id], 140000);

    $item = $payment->orders->sole()->items->sole();
    expect($item->price)->toBe('1400.00')
        ->and($item->offer_id)->toBe($this->offer->id)
        ->and($payment->orders->sole()->subtotal)->toBe('1400.00');
});

it('marks the offer used once the order is paid, and keeps it if the checkout is abandoned', function () {
    $checkout = app(CheckoutService::class);

    $abandoned = $checkout->start($this->buyer, [$this->listing->id], 140000);
    $checkout->cancel($abandoned, PaymentStatus::Cancelled, 'Cancelled by the buyer');
    expect($this->offer->fresh()->status)->toBe(OfferStatus::Accepted);

    $payment = $checkout->start($this->buyer, [$this->listing->id], 140000);
    $payment->orders->sole()->transitionTo(OrderStatus::Placed);
    expect($this->offer->fresh()->status)->toBe(OfferStatus::Used);
});

it('shows the agreed price in the cart with the listing price struck through', function () {
    $this->actingAs($this->buyer)->get(route('cart.index'))
        ->assertOk()->assertSee('Tk 1,400')->assertSee('Your offer');
});
