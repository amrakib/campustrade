<?php

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayError;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentCallbackService;
use App\Services\Payments\PaymentGateway;

/* F7: what happens when the gateway calls back. */

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->listings = collect([
        Listing::factory()->create(['user_id' => User::factory()->create()->id, 'price' => 1800]),
        Listing::factory()->create(['user_id' => User::factory()->create()->id, 'price' => 750]),
    ]);
    foreach ($this->listings as $listing) {
        app(CartService::class)->add($this->buyer, $listing);
    }
    $this->payment = app(CheckoutService::class)->start(
        $this->buyer,
        $this->listings->pluck('id')->all(),
        (int) round($this->listings->sum(fn ($l) => (float) $l->price) * 100),
    );
    $this->success = fn () => app(PaymentCallbackService::class)->handle($this->payment->tran_id, 'success', ['val_id' => 'FAKE-'.$this->payment->tran_id]);
});

function expectReleased(PaymentStatus $status, string $note): void
{
    $payment = test()->payment->fresh();
    expect($payment->status)->toBe($status);
    foreach ($payment->orders as $order) {
        expect($order->status)->toBe(OrderStatus::Cancelled)->and($order->cancellation_reason)->toBe($note);
    }
    expect(test()->listings->map(fn ($l) => $l->fresh())->every(fn ($l) => $l->status === ListingStatus::Active && $l->reserved_until === null))->toBeTrue();
}

it('success marks the payment paid, places the orders, sells the listings and empties them from the cart', function () {
    $other = User::factory()->create();
    app(CartService::class)->add($other, $this->listings[0]);

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->val_id)->toBe('FAKE-'.$payment->tran_id)
        ->and($payment->gateway_payload)->not->toBeEmpty()
        ->and($payment->orders)->toHaveCount(2);
    foreach ($payment->orders as $order) {
        expect($order->status)->toBe(OrderStatus::Placed)
            ->and($order->statusHistories()->where('from_status', 'pending_payment')->where('to_status', 'placed')->count())->toBe(1);
    }
    foreach ($this->listings as $listing) {
        $fresh = $listing->fresh();
        expect($fresh->status)->toBe(ListingStatus::Sold)->and($fresh->reserved_until)->toBeNull();
    }
    expect(CartItem::where('user_id', $this->buyer->id)->count())->toBe(0)
        ->and(CartItem::where('user_id', $other->id)->count())->toBe(1);
});

it('rejects a validation whose amount does not match', function () {
    $this->mock(PaymentGateway::class)->shouldReceive('validate')->andReturn([
        'status' => 'VALID', 'tran_id' => $this->payment->tran_id, 'amount' => '1.00', 'currency' => 'BDT', 'raw' => [],
    ]);

    ($this->success)();

    expectReleased(PaymentStatus::Failed, 'Payment could not be verified');
});

it('a validation status other than VALID or VALIDATED is a failure', function (string $status) {
    $this->mock(PaymentGateway::class)->shouldReceive('validate')->andReturn([
        'status' => $status, 'tran_id' => $this->payment->tran_id, 'amount' => $this->payment->amount, 'currency' => 'BDT', 'raw' => [],
    ]);

    ($this->success)();

    expectReleased(PaymentStatus::Failed, 'Payment could not be verified');
})->with(['FAILED', 'INVALID_TRANSACTION', '']);

it('a gateway error during validation leaves the payment open', function () {
    $this->mock(PaymentGateway::class)->shouldReceive('validate')->andThrow(new PaymentGatewayError('down'));

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Initiated)
        ->and($payment->orders->every(fn ($o) => $o->status === OrderStatus::PendingPayment))->toBeTrue()
        ->and($this->listings->every(fn ($l) => $l->fresh()->status === ListingStatus::Reserved))->toBeTrue();
});

it('fail and cancel release the items', function (string $outcome, PaymentStatus $status, string $note) {
    $payment = app(PaymentCallbackService::class)->handle($this->payment->tran_id, $outcome, []);

    expect($payment->status)->toBe($status);
    expectReleased($status, $note);
})->with([
    'fail' => ['fail', PaymentStatus::Failed, 'Payment failed'],
    'cancel' => ['cancel', PaymentStatus::Cancelled, 'Payment cancelled'],
]);

it('handles a duplicate callback', function () {
    ($this->success)();
    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid);
    foreach ($payment->orders as $order) {
        expect($order->statusHistories()->where('to_status', 'placed')->count())->toBe(1);
    }
});

it('a failure callback after payment changes nothing', function () {
    ($this->success)();

    $payment = app(PaymentCallbackService::class)->handle($this->payment->tran_id, 'fail', []);

    expect($payment->status)->toBe(PaymentStatus::Paid);
});

it('ignores an unknown tran_id', function () {
    expect(app(PaymentCallbackService::class)->handle('nope', 'success', ['val_id' => 'FAKE-nope']))->toBeNull();
});

it('late success completes when the items are still free', function () {
    $this->travel(16)->minutes();
    app(CheckoutService::class)->releaseExpired();
    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Expired);

    $payment = ($this->success)();

    $orders = $payment->orders->groupBy(fn ($o) => $o->status->value);
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($orders['cancelled'])->toHaveCount(2)
        ->and($orders['placed'])->toHaveCount(2)
        ->and($orders['placed']->every(fn ($o) => preg_match('/^CT-\d{4}-\d{6}$/', $o->number) === 1))->toBeTrue()
        ->and($orders['placed']->flatMap->items->pluck('listing_id')->sort()->values()->all())->toBe($this->listings->pluck('id')->sort()->values()->all())
        ->and($this->listings->every(fn ($l) => $l->fresh()->status === ListingStatus::Sold))->toBeTrue();
});

it('late success with an item sold meanwhile refunds the buyer', function () {
    $this->travel(16)->minutes();
    app(CheckoutService::class)->releaseExpired();
    $this->listings[0]->forceFill(['status' => ListingStatus::Sold])->save();

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->every(fn ($o) => $o->status === OrderStatus::Cancelled
            && $o->cancellation_reason === 'Items were sold before your payment arrived; refunded to your wallet'))->toBeTrue()
        ->and($this->listings[1]->fresh()->status)->toBe(ListingStatus::Active);
});

it('late success after a price change refunds the buyer', function () {
    $this->travel(16)->minutes();
    app(CheckoutService::class)->releaseExpired();
    $this->listings[0]->forceFill(['price' => 1900])->save();

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->every(fn ($o) => $o->status === OrderStatus::Cancelled
            && $o->cancellation_reason === 'Items were sold before your payment arrived; refunded to your wallet'))->toBeTrue()
        ->and($this->listings->every(fn ($l) => $l->fresh()->status === ListingStatus::Active))->toBeTrue();
});

it('success with an item gone frees the other held items', function () {
    $this->listings[0]->forceFill(['status' => ListingStatus::Sold])->save();

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->every(fn ($o) => $o->status === OrderStatus::Cancelled
            && $o->cancellation_reason === 'Items were sold before your payment arrived; refunded to your wallet'))->toBeTrue();
    $other = $this->listings[1]->fresh();
    expect($other->status)->toBe(ListingStatus::Active)->and($other->reserved_until)->toBeNull();
});

it('an unknown outcome is rejected', function () {
    app(PaymentCallbackService::class)->handle($this->payment->tran_id, 'bogus', []);
})->throws(InvalidArgumentException::class);

it('late success never frees an item another buyer has since reserved', function () {
    $this->travel(16)->minutes();
    app(CheckoutService::class)->releaseExpired();
    $rival = User::factory()->create();
    app(CartService::class)->add($rival, $this->listings[0]);
    app(CheckoutService::class)->start($rival, [$this->listings[0]->id], 180000);
    $until = $this->listings[0]->fresh()->reserved_until;

    $payment = ($this->success)();

    $held = $this->listings[0]->fresh();
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->every(fn ($o) => $o->cancellation_reason === 'Items were sold before your payment arrived; refunded to your wallet'))->toBeTrue()
        ->and($held->status)->toBe(ListingStatus::Reserved)
        ->and($held->reserved_until->equalTo($until))->toBeTrue();
});

it('a paid callback on a payment replaced by a second checkout records a refund and leaves the new hold alone', function () {
    $second = app(CheckoutService::class)->start($this->buyer, $this->listings->pluck('id')->all(), 255000);
    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Cancelled);
    $until = $this->listings[0]->fresh()->reserved_until;

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->every(fn ($o) => $o->status === OrderStatus::Cancelled
            && $o->cancellation_reason === 'Items were sold before your payment arrived; refunded to your wallet'))->toBeTrue()
        ->and($second->fresh()->status)->toBe(PaymentStatus::Initiated);
    foreach ($this->listings as $listing) {
        $held = $listing->fresh();
        expect($held->status)->toBe(ListingStatus::Reserved)->and($held->reserved_until->equalTo($until))->toBeTrue();
    }
});

it('a paid callback on a cancelled payment with the items still free places fresh orders', function () {
    app(PaymentCallbackService::class)->handle($this->payment->tran_id, 'cancel', []);

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->where('status', OrderStatus::Placed))->toHaveCount(2)
        ->and($this->listings->every(fn ($l) => $l->fresh()->status === ListingStatus::Sold))->toBeTrue();
});

it('a paid callback on a failed payment with an item sold meanwhile refunds the buyer', function () {
    app(PaymentCallbackService::class)->handle($this->payment->tran_id, 'fail', []);
    $this->listings[0]->forceFill(['status' => ListingStatus::Sold])->save();

    $payment = ($this->success)();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->orders->every(fn ($o) => $o->status === OrderStatus::Cancelled
            && $o->cancellation_reason === 'Items were sold before your payment arrived; refunded to your wallet'))->toBeTrue();
});
