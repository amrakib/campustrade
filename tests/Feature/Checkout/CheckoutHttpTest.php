<?php

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayError;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\Payments\PaymentGateway;

/* F7: checkout pages, gateway callbacks and the fake pay page over HTTP. */

beforeEach(function () {
    config(['services.sslcommerz.driver' => 'fake']);
    $this->buyer = User::factory()->create();
    $this->a = Listing::factory()->create(['user_id' => User::factory()->create(['name' => 'Aisha Rahman'])->id, 'price' => 1800, 'title' => 'Calculus textbook']);
    $this->b = Listing::factory()->create(['user_id' => User::factory()->create(['name' => 'Bilal Hasan'])->id, 'price' => 750, 'title' => 'Desk lamp']);
    foreach ([$this->a, $this->b] as $l) {
        app(CartService::class)->add($this->buyer, $l);
    }
    $this->post = fn (array $ids, int $total) => $this->actingAs($this->buyer)
        ->post(route('checkout.store'), ['listing_ids' => $ids, 'expected_total' => $total]);
    $this->payment = fn () => app(CheckoutService::class)->start($this->buyer, [$this->a->id, $this->b->id], 255000);
});

it('review page lists available items by seller with the total and the hold note', function () {
    $sold = Listing::factory()->sold()->create(['title' => 'Gone camera']);
    $this->buyer->cartItems()->create(['listing_id' => $sold->id]);

    $this->actingAs($this->buyer)->get(route('checkout.show'))
        ->assertOk()
        ->assertSee('Calculus textbook')
        ->assertSee('Desk lamp')
        ->assertSee('Aisha Rahman')
        ->assertSee('Tk 2,550')
        ->assertSee('for 15 minutes while you pay')
        ->assertSee('name="expected_total" value="255000"', false)
        ->assertDontSee('name="listing_ids[]" value="'.$sold->id.'"', false);
});

it('review page redirects to the cart when nothing can be bought', function () {
    $this->buyer->cartItems()->delete();

    $this->actingAs($this->buyer)->get(route('checkout.show'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('status', 'Your cart has nothing that can be bought right now.');
});

it('paying redirects to the gateway', function () {
    $response = ($this->post)([$this->a->id, $this->b->id], 255000);

    $response->assertRedirect(route('payments.fake', Payment::firstOrFail()->tran_id));
});

it('a refusal returns to the review page with the message', function () {
    $this->b->forceFill(['status' => ListingStatus::Sold])->save();

    ($this->post)([$this->a->id, $this->b->id], 255000)
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'Desk lamp'));
});

it('a stale total is refused', function () {
    ($this->post)([$this->a->id, $this->b->id], 100)
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'Prices changed'));
});

it('validates the form', function () {
    $this->actingAs($this->buyer)->post(route('checkout.store'), ['listing_ids' => [$this->a->id, $this->a->id]])
        ->assertSessionHasErrors(['listing_ids.0', 'expected_total']);
});

it('a gateway failure cancels the payment and says nothing was charged', function () {
    app()->bind(PaymentGateway::class, fn () => new class implements PaymentGateway
    {
        public function start(Payment $payment, User $buyer): string
        {
            throw new PaymentGatewayError('down');
        }

        public function validate(string $valId): array
        {
            throw new PaymentGatewayError('down');
        }

        public function isGenuineCallback(array $payload): bool
        {
            return false;
        }
    });

    ($this->post)([$this->a->id, $this->b->id], 255000)
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHas('status', "The payment service didn't respond. Nothing was charged; try again.");

    expect(Payment::firstOrFail()->status)->toBe(PaymentStatus::Cancelled)
        ->and($this->a->fresh()->status)->toBe(ListingStatus::Active)
        ->and($this->b->fresh()->status)->toBe(ListingStatus::Active);
});

it('fake page shows the amount and three buttons to the payer only', function () {
    $this->a->forceFill(['price' => 2700])->save();
    $payment = app(CheckoutService::class)->start($this->buyer, [$this->a->id, $this->b->id], 345000);

    $this->actingAs($this->buyer)->get(route('payments.fake', $payment->tran_id))
        ->assertOk()
        ->assertSee('Tk 3,450')
        ->assertSee('Test payment page. No real money moves.')
        ->assertSeeInOrder(['Pay', 'Fail', 'Cancel']);

    $this->actingAs(User::factory()->create())->get(route('payments.fake', $payment->tran_id))->assertForbidden();
});

it('fake page is a 404 unless the fake driver is on', function () {
    $payment = ($this->payment)();
    config(['services.sslcommerz.driver' => 'sslcommerz']);

    $this->actingAs($this->buyer)->get(route('payments.fake', $payment->tran_id))->assertNotFound();
});

it('callbacks work without a session or CSRF token and redirect to the result', function () {
    $payment = ($this->payment)();

    $this->post(route('payments.success'), ['tran_id' => $payment->tran_id, 'val_id' => 'FAKE-'.$payment->tran_id])
        ->assertStatus(303)
        ->assertRedirect(route('checkout.result', $payment->tran_id));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

it('callbacks set no cookie', function () {
    $payment = ($this->payment)();

    $response = $this->post(route('payments.fail'), ['tran_id' => $payment->tran_id]);

    expect($response->headers->getCookies())->toBeEmpty()
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Failed);
});

it('a callback for an unknown payment goes home', function () {
    $this->post(route('payments.cancel'), ['tran_id' => 'nope'])->assertRedirect(route('home'));
});

it('result page shows placed orders', function () {
    $payment = ($this->payment)();
    $this->post(route('payments.success'), ['tran_id' => $payment->tran_id, 'val_id' => 'FAKE-'.$payment->tran_id]);

    $response = $this->actingAs($this->buyer)->get(route('checkout.result', $payment->tran_id))
        ->assertOk()
        ->assertSee('Order placed')
        ->assertSee('Calculus textbook');
    foreach ($payment->orders as $order) {
        $response->assertSee($order->number);
    }
});

it('result page for a failed payment says the items are back on the board', function () {
    $payment = ($this->payment)();
    $this->post(route('payments.fail'), ['tran_id' => $payment->tran_id]);

    $this->actingAs($this->buyer)->get(route('checkout.result', $payment->tran_id))
        ->assertOk()
        ->assertSee("Your payment didn't go through", false)
        ->assertSee('back on the board');
});

it('result page for a paid payment with no placed orders says the money is in the wallet', function () {
    $payment = ($this->payment)();
    app(CheckoutService::class)->cancel($payment, PaymentStatus::Expired, 'Payment not completed in 15 minutes');
    $payment->forceFill(['status' => PaymentStatus::Paid])->save();
    Order::where('payment_id', $payment->id)->get()->each->forceFill(['cancellation_reason' => 'Sold before the payment arrived'])->each->save();

    $this->actingAs($this->buyer)->get(route('checkout.result', $payment->tran_id))
        ->assertOk()
        ->assertSee(route('wallet.show'))
        ->assertSee('Sold before the payment arrived')
        ->assertDontSee('Order placed');
});

it('result page for an unconfirmed payment asks to reload', function () {
    $payment = ($this->payment)();

    $this->actingAs($this->buyer)->get(route('checkout.result', $payment->tran_id))
        ->assertOk()
        ->assertSee("We're still confirming your payment.", false)
        ->assertSee('href="'.route('checkout.result', $payment->tran_id).'"', false);
});

it('another user cannot see a result page', function () {
    $payment = ($this->payment)();

    $this->actingAs(User::factory()->create())->get(route('checkout.result', $payment->tran_id))->assertForbidden();
});

it('ipn answers 200 and is idempotent', function () {
    $payment = ($this->payment)();
    $body = ['tran_id' => $payment->tran_id, 'status' => 'VALID', 'val_id' => 'FAKE-'.$payment->tran_id];

    $this->post(route('payments.ipn'), $body)->assertOk();
    $this->post(route('payments.ipn'), $body)->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
    foreach ($payment->orders as $order) {
        expect($order->statusHistories()->where('to_status', OrderStatus::Placed->value)->count())->toBe(1);
    }
});

it('cart Checkout button links to the review page when something is available', function () {
    $this->actingAs($this->buyer)->get(route('cart.index'))
        ->assertSee('href="'.route('checkout.show').'"', false)
        ->assertDontSee('Checkout opens soon');
});

it('cart Checkout button stays disabled when nothing is available', function () {
    $this->a->forceFill(['status' => ListingStatus::Sold])->save();
    $this->b->forceFill(['status' => ListingStatus::Sold])->save();

    $this->actingAs($this->buyer)->get(route('cart.index'))
        ->assertDontSee('href="'.route('checkout.show').'"', false);
});

it('after starting a checkout the buyer can go back and pay again', function () {
    $first = ($this->payment)();

    $this->actingAs($this->buyer)->get(route('checkout.show'))
        ->assertOk()
        ->assertSee('Calculus textbook')
        ->assertSee('name="expected_total" value="255000"', false);
    $this->actingAs($this->buyer)->get(route('cart.index'))->assertSee('href="'.route('checkout.show').'"', false);

    ($this->post)([$this->a->id, $this->b->id], 255000)->assertRedirect();

    $second = Payment::where('id', '!=', $first->id)->firstOrFail();
    expect($first->fresh()->status)->toBe(PaymentStatus::Cancelled)
        ->and($second->status)->toBe(PaymentStatus::Initiated)
        ->and($this->a->fresh()->status)->toBe(ListingStatus::Reserved)
        ->and($second->orders()->with('items')->get()->flatMap->items->pluck('listing_id')->sort()->values()->all())
        ->toBe([$this->a->id, $this->b->id]);
});

it('an item another buyer is holding is still not available at checkout', function () {
    $rival = User::factory()->create();
    app(CartService::class)->add($rival, $this->a);
    app(CheckoutService::class)->start($rival, [$this->a->id], 180000);

    $this->actingAs($this->buyer)->get(route('checkout.show'))
        ->assertDontSee('name="listing_ids[]" value="'.$this->a->id.'"', false);
});

it('array tran_id or val_id input does not crash a callback', function () {
    $this->post(route('payments.success'), ['tran_id' => ['x']])->assertRedirect(route('home'));

    $payment = ($this->payment)();
    $this->post(route('payments.success'), ['tran_id' => $payment->tran_id, 'val_id' => ['x']])->assertRedirect();
    $this->post(route('payments.ipn'), ['tran_id' => ['x']])->assertOk();
});

it('refuses the fake gateway driver in production', function () {
    config(['services.sslcommerz.driver' => 'fake']);
    app()->detectEnvironment(fn () => 'production');

    app(PaymentGateway::class);
})->throws(InvalidArgumentException::class, 'fake');

it('ignores a fail or cancel callback that SSLCommerz did not sign, and honours a signed one', function (string $callback) {
    config(['services.sslcommerz.driver' => 'sslcommerz', 'services.sslcommerz.store_password' => 'testpass']);
    $payment = ($this->payment)();

    // Anyone can post to these URLs; without our store password they can't sign, so nothing changes.
    $this->post(route("payments.{$callback}"), ['tran_id' => $payment->tran_id, 'status' => 'FAILED']);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Initiated);

    $this->post(route("payments.{$callback}"), sslcommerzSigned(['tran_id' => $payment->tran_id, 'status' => 'FAILED']));
    expect($payment->fresh()->status)->not->toBe(PaymentStatus::Initiated);
})->with(['fail', 'cancel']);
