<?php

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Exceptions\OrderChanged;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Facades\Event;

/* F8: order actions move the status, record who did it, and free items on cancel. */

beforeEach(function () {
    $this->orders = app(OrderService::class);
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
});

it('confirm moves placed to confirmed and records the seller', function () {
    $order = $this->orders->confirm(orderBetween($this->buyer, $this->seller), $this->seller);

    $last = $order->statusHistories->last();
    expect($order->status)->toBe(OrderStatus::Confirmed)
        ->and($last->to_status)->toBe(OrderStatus::Confirmed)
        ->and($last->changed_by)->toBe($this->seller->id);
});

it('markHandedOver moves confirmed to handed over', function () {
    $order = $this->orders->markHandedOver(orderBetween($this->buyer, $this->seller, 'confirmed'), $this->seller, '123456');

    expect($order->status)->toBe(OrderStatus::HandedOver)
        ->and($order->handed_over_at)->not->toBeNull();
});

it('seller cancel frees the items and records the reason', function () {
    $order = $this->orders->cancel(orderBetween($this->buyer, $this->seller, 'confirmed'), $this->seller, 'Too busy this week');

    expect($order->status)->toBe(OrderStatus::Cancelled)
        ->and($order->cancellation_reason)->toBe('Too busy this week')
        ->and($order->items->first()->listing->fresh()->status)->toBe(ListingStatus::Active);
});

it('cancel without a reason uses the default note', function (string $who, string $note) {
    $order = $this->orders->cancel(orderBetween($this->buyer, $this->seller), $this->{$who}, null);

    expect($order->cancellation_reason)->toBe($note);
})->with([
    'buyer' => ['buyer', 'Cancelled by the buyer'],
    'seller' => ['seller', 'Cancelled by the seller'],
]);

it('a buyer cannot cancel once the seller has confirmed, even if the page was stale', function () {
    $stale = orderBetween($this->buyer, $this->seller);
    $this->orders->confirm(Order::find($stale->id), $this->seller);

    expect(fn () => $this->orders->cancel($stale, $this->buyer, null))->toThrow(OrderChanged::class);

    expect($stale->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($stale->items->first()->listing->fresh()->status)->toBe(ListingStatus::Sold);
});

it('completeByBuyer moves handed over to completed', function () {
    $order = $this->orders->completeByBuyer(orderBetween($this->buyer, $this->seller, 'handed_over'), $this->buyer);

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->completed_at)->not->toBeNull();
});

it('a repeated action throws OrderChanged and records nothing new', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $this->orders->confirm($order, $this->seller);

    expect(fn () => $this->orders->confirm($order, $this->seller))->toThrow(OrderChanged::class, 'This order changed while you were looking at it.');
    expect($order->statusHistories()->where('to_status', 'confirmed')->count())->toBe(1);
});

it('fires the status-changed event once per change, after commit', function () {
    $order = orderBetween($this->buyer, $this->seller);
    Event::fake([OrderStatusChanged::class]);

    $this->orders->confirm($order, $this->seller);

    Event::assertDispatchedTimes(OrderStatusChanged::class, 1);
    Event::assertDispatched(OrderStatusChanged::class, fn ($e) => $e->from === OrderStatus::Placed && $e->order->is($order));
});
