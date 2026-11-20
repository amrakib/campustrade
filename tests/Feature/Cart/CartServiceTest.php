<?php

use App\Exceptions\CartRefusal;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\User;
use App\Services\CartService;
use App\Services\CartSummary;

/* F6: cart rules and seller-grouped totals. */

beforeEach(function () {
    $this->cart = app(CartService::class);
    $this->buyer = User::factory()->create();
});

it('adds an active sale listing', function () {
    $this->cart->add($this->buyer, Listing::factory()->create());

    expect($this->cart->count($this->buyer))->toBe(1);
});

it('keeps one row when the same item is added twice', function () {
    $listing = Listing::factory()->create();

    $this->cart->add($this->buyer, $listing);
    $this->cart->add($this->buyer, $listing);

    expect(CartItem::where('user_id', $this->buyer->id)->count())->toBe(1);
});

it("refuses the student's own listing", function () {
    $own = Listing::factory()->create(['user_id' => $this->buyer->id]);

    expect(fn () => $this->cart->add($this->buyer, $own))
        ->toThrow(CartRefusal::class, "This is your own listing, so you can't add it to your cart.");
});

it('refuses sold and reserved listings', function (string $state, string $message) {
    $listing = Listing::factory()->{$state}()->create();

    expect(fn () => $this->cart->add($this->buyer, $listing))->toThrow(CartRefusal::class, $message);
})->with([
    'sold' => ['sold', 'This item is already sold.'],
    'reserved' => ['reserved', 'Someone is paying for this item right now.'],
]);

it('refuses rent and service listings', function (string $state) {
    $listing = Listing::factory()->{$state}()->create();

    expect(fn () => $this->cart->add($this->buyer, $listing))
        ->toThrow(CartRefusal::class, 'Only items for sale can go in the cart. Rentals and services are booked instead.');
})->with(['forRent', 'service']);

it('refuses suspended users', function () {
    $suspended = User::factory()->suspended()->create();

    expect(fn () => $this->cart->add($suspended, Listing::factory()->create()))
        ->toThrow(CartRefusal::class, "Your account is suspended, so you can't buy right now.");
});

it('groups by seller and totals only available items', function () {
    $sellerA = User::factory()->create(['name' => 'Aisha Rahman']);
    $sellerB = User::factory()->create(['name' => 'Bilal Hasan']);
    $this->cart->add($this->buyer, Listing::factory()->create(['user_id' => $sellerA->id, 'price' => 1800]));
    $this->cart->add($this->buyer, Listing::factory()->create(['user_id' => $sellerA->id, 'price' => 750]));
    $later = Listing::factory()->create(['user_id' => $sellerB->id, 'price' => 900]);
    $this->cart->add($this->buyer, $later);
    $later->forceFill(['status' => 'sold'])->save();

    $summary = $this->cart->summary($this->buyer);

    expect($summary->total)->toBe(255000)
        ->and($summary->availableCount)->toBe(2)
        ->and($summary->itemCount)->toBe(3)
        ->and($summary->groups->pluck('seller.name')->all())->toBe(['Aisha Rahman', 'Bilal Hasan'])
        ->and($summary->groups[0]['subtotal'])->toBe(255000)
        ->and($summary->groups[1]['items'])->toHaveCount(1)
        ->and($summary->groups[1]['subtotal'])->toBe(0);
});

it('removes an item and recalculates', function () {
    $keep = $this->cart->add($this->buyer, Listing::factory()->create(['price' => 1200]));
    $drop = $this->cart->add($this->buyer, Listing::factory()->create(['price' => 300]));

    $this->cart->remove($drop);

    expect($this->cart->summary($this->buyer)->total)->toBe(120000)
        ->and($this->cart->count($this->buyer))->toBe(1)
        ->and($keep->fresh())->not->toBeNull();
});

it('formats money', function () {
    expect(CartSummary::money(180050))->toBe('Tk 1,800.50')
        ->and(CartSummary::money(75000))->toBe('Tk 750');
});
