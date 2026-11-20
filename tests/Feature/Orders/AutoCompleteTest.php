<?php

use App\Enums\OrderStatus;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Console\Scheduling\Schedule;

/* F8: handed-over orders complete on their own 24 hours later if the buyer doesn't confirm. */

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
});

it('completes orders handed over 24 hours ago', function () {
    $order = orderBetween($this->buyer, $this->seller, 'handed_over');
    $this->travel(25)->hours();

    $this->artisan('orders:auto-complete')
        ->expectsOutput('Completed 1 order(s).')
        ->assertSuccessful();

    $last = $order->statusHistories()->get()->last();
    expect($order->fresh()->status)->toBe(OrderStatus::Completed)
        ->and($last->note)->toBe('Completed automatically 24 hours after handover')
        ->and($last->changed_by)->toBeNull();
});

it('leaves recent handovers alone', function () {
    $order = orderBetween($this->buyer, $this->seller, 'handed_over');
    $this->travel(23)->hours();

    expect(app(OrderService::class)->autoComplete())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::HandedOver);
});

it('skips orders the buyer completed meanwhile', function () {
    $order = orderBetween($this->buyer, $this->seller, 'handed_over');
    $this->travel(25)->hours();
    app(OrderService::class)->completeByBuyer($order, $this->buyer);

    expect(app(OrderService::class)->autoComplete())->toBe(0)
        ->and($order->statusHistories()->where('to_status', 'completed')->count())->toBe(1);
});

it('is scheduled every ten minutes without overlapping', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'orders:auto-complete'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/10 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
