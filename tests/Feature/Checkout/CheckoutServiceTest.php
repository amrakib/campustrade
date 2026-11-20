<?php

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutRefusal;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;

/* F7: reserving items, creating one order per seller, and releasing holds. */

beforeEach(function () {
    $this->checkout = app(CheckoutService::class);
    $this->buyer = User::factory()->create();
    $this->sellerA = User::factory()->create();
    $this->sellerB = User::factory()->create();
    $this->a1 = Listing::factory()->create(['user_id' => $this->sellerA->id, 'price' => 1800]);
    $this->a2 = Listing::factory()->create(['user_id' => $this->sellerA->id, 'price' => 750]);
    $this->b1 = Listing::factory()->create(['user_id' => $this->sellerB->id, 'price' => 900]);
    foreach ([$this->a1, $this->a2, $this->b1] as $listing) {
        app(CartService::class)->add($this->buyer, $listing);
    }
    $this->ids = [$this->a1->id, $this->a2->id, $this->b1->id];
});

it('creates one payment, one order per seller and snapshot items', function () {
    $this->freezeSecond();

    $payment = $this->checkout->start($this->buyer, $this->ids, 345000);

    expect($payment->purpose)->toBe(PaymentPurpose::Checkout)
        ->and($payment->amount)->toBe('3450.00')
        ->and($payment->status)->toBe(PaymentStatus::Initiated)
        ->and($payment->expires_at->toIso8601String())->toBe(now()->addMinutes(15)->toIso8601String())
        ->and($payment->tran_id)->toStartWith('CT')
        ->and(strlen($payment->tran_id))->toBeLessThanOrEqual(30)
        ->and(Payment::count())->toBe(1);

    $orders = $payment->orders->sortBy('subtotal')->values();
    expect($orders)->toHaveCount(2)
        ->and($orders[0]->subtotal)->toBe('900.00')
        ->and($orders[0]->commission_amount)->toBe('45.00')
        ->and($orders[1]->subtotal)->toBe('2550.00')
        ->and($orders[1]->commission_amount)->toBe('127.50');
    foreach ($orders as $order) {
        expect($order->status)->toBe(OrderStatus::PendingPayment)
            ->and($order->number)->toMatch('/^CT-\d{4}-\d{6}$/');
    }

    $items = $orders->flatMap->items;
    expect($items)->toHaveCount(3);
    foreach ([$this->a1, $this->a2, $this->b1] as $listing) {
        $item = $items->firstWhere('listing_id', $listing->id);
        expect($item->title)->toBe($listing->title)->and($item->price)->toBe($listing->price);
        $listing->refresh();
        expect($listing->status)->toBe(ListingStatus::Reserved)
            ->and($listing->reserved_until->equalTo($payment->expires_at))->toBeTrue();
    }
});

it('a second buyer cannot check out an item reserved for the first', function () {
    $this->checkout->start($this->buyer, $this->ids, 345000);
    $other = User::factory()->create();
    $other->cartItems()->create(['listing_id' => $this->a1->id]); // added before the first buyer reserved it

    expect(fn () => $this->checkout->start($other, [$this->a1->id], 180000))
        ->toThrow(CheckoutRefusal::class, 'Some items changed while you were checking out');
    expect(Payment::where('user_id', $other->id)->count())->toBe(0)
        ->and(Order::count())->toBe(2);
});

it('refuses when a posted listing is no longer available', function () {
    $this->b1->forceFill(['status' => 'sold'])->save();

    expect(fn () => $this->checkout->start($this->buyer, $this->ids, 345000))
        ->toThrow(CheckoutRefusal::class, $this->b1->title);

    expect(Payment::count())->toBe(0)
        ->and(Order::count())->toBe(0)
        ->and($this->a1->refresh()->status)->toBe(ListingStatus::Active);
});

it('refuses when the total changed since the review page', function () {
    $this->b1->forceFill(['price' => 950])->save();

    expect(fn () => $this->checkout->start($this->buyer, $this->ids, 345000))
        ->toThrow(CheckoutRefusal::class, 'The new total is Tk 3,500.');

    expect(Payment::count())->toBe(0)
        ->and(Order::count())->toBe(0)
        ->and(Listing::whereIn('id', $this->ids)->where('status', 'active')->count())->toBe(3);
});

it('refuses the buyer own listing and a rental in the posted ids', function (string $kind) {
    $listing = $kind === 'own'
        ? Listing::factory()->create(['user_id' => $this->buyer->id])
        : Listing::factory()->forRent()->create();
    $this->buyer->cartItems()->create(['listing_id' => $listing->id]);

    expect(fn () => $this->checkout->start($this->buyer, [$listing->id], 0))
        ->toThrow(CheckoutRefusal::class, $listing->title);
    expect(Payment::count())->toBe(0)->and(Order::count())->toBe(0);
})->with(['own', 'rent']);

it('refuses an empty selection', function () {
    expect(fn () => $this->checkout->start($this->buyer, [999999], 0))
        ->toThrow(CheckoutRefusal::class, 'Your cart has nothing that can be bought right now.');
});

it('refuses suspended buyers', function () {
    $this->buyer->forceFill(['suspended_at' => now()])->save();

    expect(fn () => $this->checkout->start($this->buyer, $this->ids, 345000))
        ->toThrow(CheckoutRefusal::class, "Your account is suspended, so you can't buy right now.");
});

it("cancels the buyer's earlier open payment before holding again", function () {
    $first = $this->checkout->start($this->buyer, $this->ids, 345000);
    $second = $this->checkout->start($this->buyer, $this->ids, 345000);

    expect($first->refresh()->status)->toBe(PaymentStatus::Cancelled)
        ->and($second->refresh()->status)->toBe(PaymentStatus::Initiated)
        ->and(Listing::whereIn('id', $this->ids)->where('status', 'reserved')->count())->toBe(3)
        ->and($first->orders()->where('status', 'cancelled')->count())->toBe(2);
});

it('cancel releases the listings and cancels the orders', function () {
    $payment = $this->checkout->start($this->buyer, $this->ids, 345000);

    $this->checkout->cancel($payment, PaymentStatus::Failed, 'Payment failed');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed);
    foreach ($payment->orders as $order) {
        expect($order->status)->toBe(OrderStatus::Cancelled)
            ->and($order->cancellation_reason)->toBe('Payment failed');
    }
    foreach (Listing::whereIn('id', $this->ids)->get() as $listing) {
        expect($listing->status)->toBe(ListingStatus::Active)->and($listing->reserved_until)->toBeNull();
    }
});

it('cancel leaves a paid payment alone', function () {
    $payment = $this->checkout->start($this->buyer, $this->ids, 345000);
    $payment->forceFill(['status' => 'paid'])->save();

    $this->checkout->cancel($payment, PaymentStatus::Cancelled, 'Nope');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders()->where('status', 'pending_payment')->count())->toBe(2)
        ->and(Listing::where('status', 'reserved')->count())->toBe(3);
});

it('releaseExpired frees holds older than 15 minutes', function () {
    $old = $this->checkout->start($this->buyer, $this->ids, 345000);

    $rental = Payment::factory()->forRental()->create(['expires_at' => now()->subMinute()]);

    $this->travel(16)->minutes();
    $other = User::factory()->create();
    $fresh = Listing::factory()->create();
    app(CartService::class)->add($other, $fresh);
    $newer = $this->checkout->start($other, [$fresh->id], (int) round((float) $fresh->price * 100));
    // start() already released the old hold; make the count assertion explicit on a second run.
    expect($old->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and(Listing::whereIn('id', $this->ids)->where('status', 'active')->count())->toBe(3)
        ->and($newer->refresh()->status)->toBe(PaymentStatus::Initiated);

    $this->travel(16)->minutes();
    expect($this->checkout->releaseExpired())->toBe(1)
        ->and($newer->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($rental->refresh()->status)->toBe(PaymentStatus::Initiated);
});
