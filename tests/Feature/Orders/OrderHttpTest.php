<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/* F8: My Orders, the order page with its timeline, and the status actions over HTTP. */

beforeEach(function () {
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
});

it('lists the buyer orders in the buying tab and the seller orders in the selling tab', function () {
    $bought = orderBetween($this->buyer, $this->seller);
    $sold = orderBetween($this->seller, $this->buyer);
    $unpaid = orderBetween($this->buyer, $this->seller, 'pending_payment');
    $strangers = orderBetween(User::factory()->create(), User::factory()->create());

    $this->actingAs($this->buyer)->get(route('orders.index'))
        ->assertOk()
        ->assertSee($bought->number)
        ->assertDontSee($sold->number)
        ->assertDontSee($unpaid->number)
        ->assertDontSee($strangers->number);

    $this->actingAs($this->buyer)->get(route('orders.index', ['tab' => 'selling']))
        ->assertOk()
        ->assertSee($sold->number)
        ->assertDontSee($bought->number);
});

it('shows an empty state when there are no orders', function () {
    $this->actingAs($this->buyer)->get(route('orders.index'))->assertOk()->assertSee('No orders yet.');
});

it('shows items, total and a timeline with every change and its time', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $this->actingAs($this->seller)->post(route('orders.confirm', $order));
    $confirmed = $order->statusHistories()->where('to_status', 'confirmed')->first();

    $this->actingAs($this->buyer)->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($order->items->first()->title)
        ->assertSee('Tk 750')
        ->assertSeeInOrder(['Placed', 'Confirmed'])
        ->assertSee('Mehjabin Seller')
        ->assertSee($confirmed->created_at->format('j M Y, g:i a'));
});

it('shows the system as CampusTrade in the timeline', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $order->statusHistories()->create(['from_status' => 'placed', 'to_status' => 'confirmed', 'changed_by' => null]);

    $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertSee('CampusTrade');
});

it('performs each action and redirects back with a message', function (string $route, string $who, string $from, OrderStatus $to, string $message) {
    $order = orderBetween($this->buyer, $this->seller, $from);

    $this->actingAs($this->{$who})->post(route($route, $order))
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHas('status', $message);

    expect($order->fresh()->status)->toBe($to);
})->with([
    'confirm' => ['orders.confirm', 'seller', 'placed', OrderStatus::Confirmed, 'Order confirmed.'],
    'cancel' => ['orders.cancel', 'buyer', 'placed', OrderStatus::Cancelled, 'Order cancelled.'],
    'complete' => ['orders.complete', 'buyer', 'handed_over', OrderStatus::Completed, 'Thanks, the order is complete.'],
]);

it('shows only the buttons the viewer may use', function () {
    $order = orderBetween($this->buyer, $this->seller);

    $this->actingAs($this->buyer)->get(route('orders.show', $order))
        ->assertSee('action="'.route('orders.cancel', $order).'"', false)
        ->assertDontSee('action="'.route('orders.confirm', $order).'"', false);

    $this->actingAs($this->seller)->get(route('orders.show', $order))
        ->assertSee('action="'.route('orders.confirm', $order).'"', false)
        ->assertSee('action="'.route('orders.cancel', $order).'"', false);
});

it('gives strangers 403 on the page and every action', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('orders.show', $order))->assertForbidden();
    foreach (['orders.confirm', 'orders.hand-over', 'orders.cancel', 'orders.complete'] as $route) {
        $this->actingAs($stranger)->post(route($route, $order))->assertForbidden();
    }
    expect($order->fresh()->status)->toBe(OrderStatus::Placed);
});

it('sends the buyer of an unpaid order to the checkout result and gives the seller 404', function () {
    $order = orderBetween($this->buyer, $this->seller, 'pending_payment');

    $this->actingAs($this->buyer)->get(route('orders.show', $order))
        ->assertRedirect(route('checkout.result', $order->payment->tran_id));
    $this->actingAs($this->seller)->get(route('orders.show', $order))->assertNotFound();
});

it('shows the stale message for a repeated action', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $this->actingAs($this->seller)->post(route('orders.confirm', $order));

    $this->actingAs($this->seller)->post(route('orders.confirm', $order))
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHas('status', 'This order changed while you were looking at it.');
});

it('validates and escapes the cancel reason', function () {
    $order = orderBetween($this->buyer, $this->seller);

    $this->actingAs($this->seller)->from(route('orders.show', $order))
        ->post(route('orders.cancel', $order), ['reason' => str_repeat('x', 201)])
        ->assertSessionHasErrors(['reason' => 'Keep the reason under 200 characters.']);
    expect($order->fresh()->status)->toBe(OrderStatus::Placed);

    $this->actingAs($this->seller)->post(route('orders.cancel', $order), ['reason' => '<b>sold out</b>']);
    $this->actingAs($this->buyer)->get(route('orders.show', $order))
        ->assertSee('&lt;b&gt;sold out&lt;/b&gt;', false)
        ->assertDontSee('<b>sold out</b>', false);
});

it('shows the refund on a cancelled paid order', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $this->actingAs($this->buyer)->post(route('orders.cancel', $order));

    $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertSee('Tk 750 went back to your wallet');
});

it('shows the Orders link in the navbar only to signed-in users', function () {
    $this->get('/')->assertDontSee('href="'.route('orders.index').'"', false);
    $this->actingAs($this->buyer)->get('/')->assertSee('href="'.route('orders.index').'"', false);
});

it('links each order number on the checkout result page to its order page', function () {
    $order = orderBetween($this->buyer, $this->seller);

    $this->actingAs($this->buyer)->get(route('checkout.result', $order->payment->tran_id))
        ->assertSee('href="'.route('orders.show', $order).'"', false);
});

it('redirects guests to login', function () {
    $order = Order::factory()->create();

    $this->get(route('orders.index'))->assertRedirect(route('login'));
    $this->get(route('orders.show', $order))->assertRedirect(route('login'));
});

it('hides orders from checkouts that were never paid', function () {
    $abandoned = orderBetween($this->buyer, $this->seller, 'pending_payment');
    $abandoned->transitionTo(OrderStatus::Cancelled, null, 'Payment not completed in 15 minutes');

    $this->actingAs($this->buyer)->get(route('orders.index'))->assertOk()->assertDontSee($abandoned->number);
    $this->actingAs($this->seller)->get(route('orders.index', ['tab' => 'selling']))->assertOk()->assertDontSee($abandoned->number);

    $this->actingAs($this->buyer)->get(route('orders.show', $abandoned))
        ->assertRedirect(route('checkout.result', $abandoned->payment->tran_id));
    $this->actingAs($this->seller)->get(route('orders.show', $abandoned))->assertNotFound();
});

it('does not show a refund on expired orders replaced by a late payment', function () {
    $old = orderBetween($this->buyer, $this->seller, 'pending_payment');
    $old->transitionTo(OrderStatus::Cancelled, null, 'Payment not completed in 15 minutes');
    // The late payment created a fresh, placed order on the same (now paid) payment.
    $fresh = Order::factory()->create(['payment_id' => $old->payment_id, 'buyer_id' => $this->buyer->id, 'seller_id' => $this->seller->id, 'status' => 'pending_payment']);
    $fresh->transitionTo(OrderStatus::Placed);

    $this->actingAs($this->buyer)->get(route('orders.index'))
        ->assertSee($fresh->number)
        ->assertDontSee($old->number)
        ->assertDontSee('went back to');
});

it('shows each item with its cover photo and a link to the post', function () {
    $order = orderBetween($this->buyer, $this->seller);
    $listing = $order->items->first()->listing;
    $listing->images()->create(['path' => 'listings/'.$listing->id.'/cover.jpg', 'position' => 0]);

    $this->actingAs($this->buyer)->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('/storage/listings/'.$listing->id.'/cover.jpg', false)
        ->assertSee('href="'.route('listings.show', $listing).'"', false);

    $this->actingAs($this->buyer)->get(route('orders.index'))
        ->assertOk()
        ->assertSee('/storage/listings/'.$listing->id.'/cover.jpg', false);
});

it('counts on the Orders badge only the orders waiting on me', function () {
    orderBetween($this->buyer, $this->seller); // placed: the seller confirms
    orderBetween($this->buyer, $this->seller, 'confirmed'); // waiting for the meetup: nobody's turn in the app
    orderBetween($this->seller, $this->buyer, 'handed_over'); // the seller bought this one: they confirm receipt
    orderBetween($this->buyer, $this->seller, 'pending_payment');

    $this->actingAs($this->seller)->get('/')->assertOk()->assertSee('2 orders waiting for you');
    $this->actingAs($this->buyer)->get('/')->assertOk()->assertDontSee('waiting for you</span>', false); // no count read out (the label also sits in data-label)
});
