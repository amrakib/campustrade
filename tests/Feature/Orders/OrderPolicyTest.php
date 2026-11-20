<?php

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/* F8: who may do what to an order, in which status (rule A). */

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
    $this->stranger = User::factory()->create();
});

it('allows each action only to the right person in the right status', function (string $who, string $status, string $ability, bool $allowed) {
    $order = orderBetween($this->buyer, $this->seller, $status);

    expect(Gate::forUser($this->{$who})->allows($ability, $order))->toBe($allowed);
})->with([
    'seller confirms placed' => ['seller', 'placed', 'confirm', true],
    'buyer cannot confirm' => ['buyer', 'placed', 'confirm', false],
    'seller cannot confirm twice' => ['seller', 'confirmed', 'confirm', false],
    'seller hands over confirmed' => ['seller', 'confirmed', 'handOver', true],
    'seller cannot hand over placed' => ['seller', 'placed', 'handOver', false],
    'buyer cannot hand over' => ['buyer', 'confirmed', 'handOver', false],
    'seller cancels placed' => ['seller', 'placed', 'cancel', true],
    'seller cancels confirmed' => ['seller', 'confirmed', 'cancel', true],
    'seller cannot cancel after handover' => ['seller', 'handed_over', 'cancel', false],
    'buyer cancels placed' => ['buyer', 'placed', 'cancel', true],
    'buyer cannot cancel confirmed' => ['buyer', 'confirmed', 'cancel', false],
    'buyer completes handed over' => ['buyer', 'handed_over', 'complete', true],
    'seller cannot complete' => ['seller', 'handed_over', 'complete', false],
    'buyer cannot complete before handover' => ['buyer', 'confirmed', 'complete', false],
    'buyer views' => ['buyer', 'placed', 'view', true],
    'seller views' => ['seller', 'completed', 'view', true],
]);

it('refuses strangers everything', function (string $ability) {
    $order = orderBetween($this->buyer, $this->seller, 'placed');

    expect(Gate::forUser($this->stranger)->allows($ability, $order))->toBeFalse();
})->with(['view', 'confirm', 'handOver', 'cancel', 'complete']);

it('refuses every action on an unpaid order, including viewing', function (string $who, string $ability) {
    $order = orderBetween($this->buyer, $this->seller, 'pending_payment');

    expect(Gate::forUser($this->{$who})->allows($ability, $order))->toBeFalse();
})->with([
    ['buyer', 'view'], ['seller', 'view'], ['seller', 'confirm'], ['buyer', 'cancel'], ['seller', 'cancel'],
]);

it('refuses viewing an order that was never placed', function () {
    $order = orderBetween($this->buyer, $this->seller, 'pending_payment');
    $order->transitionTo(OrderStatus::Cancelled, null, 'Payment failed');

    expect(Gate::forUser($this->buyer)->allows('view', $order->fresh()))->toBeFalse()
        ->and(Gate::forUser($this->seller)->allows('view', $order->fresh()))->toBeFalse();
});
