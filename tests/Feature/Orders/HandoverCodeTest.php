<?php

use App\Enums\OrderStatus;
use App\Exceptions\HandoverCodeWrong;
use App\Models\User;
use App\Services\OrderService;

/* F10: the buyer's one-time code confirms the handover; 5 wrong codes lock it. */

beforeEach(function () {
    $this->orders = app(OrderService::class);
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
});

it('gives the order a 6-digit code when the seller confirms it', function () {
    $order = $this->orders->confirm(orderBetween($this->buyer, $this->seller, 'placed'), $this->seller);

    expect($order->handover_code)->toMatch('/^\d{6}$/');
});

it('keeps the code out of arrays and JSON', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');

    expect($order->toArray())->not->toHaveKey('handover_code')
        ->and($order->getRawOriginal('handover_code'))->not->toContain('123456'); // stored encrypted
});

it('shows the code to the buyer and a code box to the seller', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');

    $this->actingAs($this->buyer)->get(route('orders.show', $order))
        ->assertOk()->assertSee('123 456')->assertDontSee('name="code"', false);

    $this->actingAs($this->seller)->get(route('orders.show', $order))
        ->assertOk()->assertDontSee('123 456')->assertSee('name="code"', false);
});

it('hands over with the right code', function () {
    $order = $this->orders->markHandedOver(orderBetween($this->buyer, $this->seller, 'confirmed'), $this->seller, '123456');

    expect($order->status)->toBe(OrderStatus::HandedOver)->and($order->handed_over_at)->not->toBeNull();
});

it('counts a wrong code and keeps the count', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');

    expect(fn () => $this->orders->markHandedOver($order, $this->seller, '000000'))
        ->toThrow(HandoverCodeWrong::class, '4 tries left');

    expect($order->fresh())->handover_attempts->toBe(1)->status->toBe(OrderStatus::Confirmed);
});

it('locks after 5 wrong codes, and then refuses even the right one', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');
    foreach (range(1, 5) as $try) {
        try {
            $this->orders->markHandedOver($order, $this->seller, '000000');
        } catch (HandoverCodeWrong) {
        }
    }

    expect($order->fresh()->isHandoverLocked())->toBeTrue();
    expect(fn () => $this->orders->markHandedOver($order, $this->seller, '123456'))->toThrow(HandoverCodeWrong::class, 'locked');
    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($this->seller->can('cancel', $order->fresh()))->toBeTrue(); // the seller can still cancel, refunding the buyer
});

it('takes the code over HTTP, with spaces, and explains a wrong one under the field', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');

    $this->actingAs($this->seller)->from(route('orders.show', $order))
        ->post(route('orders.hand-over', $order), ['code' => '111 111'])
        ->assertSessionHasErrors(['code' => "That code doesn't match. 4 tries left."]);

    $this->actingAs($this->seller)->post(route('orders.hand-over', $order), ['code' => '123 456'])
        ->assertRedirect(route('orders.show', $order))->assertSessionHas('status');
    expect($order->fresh()->status)->toBe(OrderStatus::HandedOver);
});

it('does not let the buyer enter the code', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');

    $this->actingAs($this->buyer)->post(route('orders.hand-over', $order), ['code' => '123456'])->assertRedirect();
    expect($order->fresh())->status->toBe(OrderStatus::Confirmed)->handover_attempts->toBe(0);
});
