<?php

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;

/* F8: orders move only Placed → Confirmed → Handed over → Completed, or Cancelled. */

it('records the initial status when an order is created', function () {
    $order = Order::factory()->pendingPayment()->create();

    expect($order->statusHistories)->toHaveCount(1)
        ->and($order->statusHistories->first()->from_status)->toBeNull()
        ->and($order->statusHistories->first()->to_status)->toBe(OrderStatus::PendingPayment);
});

it('walks the full lifecycle and time-stamps every change', function () {
    $order = Order::factory()->pendingPayment()->create();

    foreach ([OrderStatus::Placed, OrderStatus::Confirmed, OrderStatus::HandedOver, OrderStatus::Completed] as $next) {
        $order->transitionTo($next, $order->seller);
    }

    $order->refresh();
    $history = $order->statusHistories;

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->handed_over_at)->not->toBeNull()
        ->and($order->completed_at)->not->toBeNull()
        ->and($history)->toHaveCount(5)
        ->and($history->pluck('to_status')->all())->toBe([
            OrderStatus::PendingPayment, OrderStatus::Placed, OrderStatus::Confirmed,
            OrderStatus::HandedOver, OrderStatus::Completed,
        ])
        ->and($history->every(fn ($h) => $h->created_at !== null))->toBeTrue();
});

it('rejects invalid transitions and leaves the order unchanged', function (string $state, OrderStatus $to) {
    $order = Order::factory()->{$state}()->create();
    $before = $order->status;

    expect(fn () => $order->transitionTo($to))->toThrow(InvalidOrderTransition::class);
    expect($order->refresh()->status)->toBe($before)
        ->and($order->statusHistories)->toHaveCount(1);
})->with([
    'skip confirmation' => ['state' => 'pendingPayment', 'to' => OrderStatus::HandedOver],
    'placed straight to completed' => ['state' => 'confirmed', 'to' => OrderStatus::Completed],
    'cancel after handover' => ['state' => 'handedOver', 'to' => OrderStatus::Cancelled],
    'reopen a cancelled order' => ['state' => 'cancelled', 'to' => OrderStatus::Placed],
    'change a completed order' => ['state' => 'completed', 'to' => OrderStatus::Cancelled],
]);

it('stores the cancellation reason', function () {
    $order = Order::factory()->create();

    $order->transitionTo(OrderStatus::Cancelled, $order->buyer, 'Changed my mind');

    expect($order->refresh()->cancellation_reason)->toBe('Changed my mind')
        ->and($order->cancelled_at)->not->toBeNull()
        ->and($order->statusHistories->last()->note)->toBe('Changed my mind');
});
