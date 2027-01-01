<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\CheckoutService;

/* F15: coupons at checkout: dates, usage limit and minimum order are checked, and a refusal says why. */

beforeEach(function () {
    $this->seller = User::factory()->create(['name' => 'Tanvir Seller']);
    $this->buyer = User::factory()->create(['name' => 'Sadia Buyer']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    // One item at Tk 1,000 (100000 poisha).
    $this->book = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Physics textbook', 'price' => 1000]);
});

/** A coupon that works right now unless the test changes it. */
function makeCoupon(array $overrides = []): Coupon
{
    return Coupon::factory()->create($overrides + [
        'code' => 'SAVE10', 'discount_type' => 'percent', 'discount_value' => 10, 'max_discount' => null,
        'min_order_amount' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addWeek(),
        'usage_limit' => null, 'is_active' => true, 'created_by' => test()->admin->id,
    ]);
}

/** Put the listings in the buyer's cart and post the checkout form, like the page does. */
function payFor(User $buyer, array $listings, ?string $code = null)
{
    foreach ($listings as $listing) {
        if (! CartItem::where('user_id', $buyer->id)->where('listing_id', $listing->id)->exists()) {
            (new CartItem)->forceFill(['user_id' => $buyer->id, 'listing_id' => $listing->id])->save();
        }
    }

    return test()->actingAs($buyer)->post(route('checkout.store'), [
        'listing_ids' => array_map(fn ($l) => $l->id, $listings),
        'expected_total' => (int) round(array_sum(array_map(fn ($l) => (float) $l->price, $listings)) * 100),
        'coupon_code' => $code,
    ]);
}

it('leaves the payment alone when no coupon is used', function () {
    payFor($this->buyer, [$this->book]);

    $payment = Payment::sole();
    expect($payment->coupon_id)->toBeNull()
        ->and($payment->subtotal)->toBe('1000.00')
        ->and($payment->discount_amount)->toBe('0.00')
        ->and($payment->amount)->toBe('1000.00');
});

it('takes a percentage off the whole checkout and counts the use', function () {
    $coupon = makeCoupon(['discount_value' => 10]);

    payFor($this->buyer, [$this->book], 'SAVE10')->assertSessionHasNoErrors();

    $payment = Payment::sole();
    expect($payment->coupon_id)->toBe($coupon->id)
        ->and($payment->subtotal)->toBe('1000.00')
        ->and($payment->discount_amount)->toBe('100.00')
        ->and($payment->amount)->toBe('900.00')
        ->and($coupon->fresh()->used_count)->toBe(1);
});

it('does not touch what the seller is owed: the order keeps the full price', function () {
    makeCoupon();

    payFor($this->buyer, [$this->book], 'SAVE10');

    expect(Order::sole()->subtotal)->toBe('1000.00');
});

it('caps a percentage coupon at its maximum discount', function () {
    makeCoupon(['discount_value' => 50, 'max_discount' => 120]);

    payFor($this->buyer, [$this->book], 'SAVE10');

    expect(Payment::sole())->discount_amount->toBe('120.00')->amount->toBe('880.00');
});

it('takes a fixed amount off, but never the last Taka', function () {
    makeCoupon(['code' => 'FLAT50', 'discount_type' => 'fixed', 'discount_value' => 50]);
    makeCoupon(['code' => 'HUGE', 'discount_type' => 'fixed', 'discount_value' => 5000]);

    payFor($this->buyer, [$this->book], 'FLAT50');
    expect(Payment::sole())->discount_amount->toBe('50.00')->amount->toBe('950.00');

    payFor($this->buyer, [$this->book], 'HUGE'); // replaces the open payment
    $open = Payment::where('status', PaymentStatus::Initiated)->sole();
    expect($open->discount_amount)->toBe('999.00')->and($open->amount)->toBe('1.00');
});

it('accepts the code in any case, with spaces around it', function () {
    makeCoupon();

    payFor($this->buyer, [$this->book], '  save10 ')->assertSessionHasNoErrors();

    expect(Payment::sole()->discount_amount)->toBe('100.00');
});

it('refuses an unknown code and reserves nothing', function () {
    payFor($this->buyer, [$this->book], 'NOPE')->assertSessionHasErrors(['coupon_code' => "That coupon code isn't valid. Check the spelling."]);

    expect(Payment::count())->toBe(0)
        ->and($this->book->fresh()->status->value)->toBe('active');
});

it('refuses an expired coupon and says when it ended', function () {
    makeCoupon(['starts_at' => now()->subWeeks(2), 'ends_at' => now()->subDay()]);

    payFor($this->buyer, [$this->book], 'SAVE10')
        ->assertSessionHasErrors(['coupon_code' => 'This coupon expired on '.now()->subDay()->format('j M Y').'.']);

    expect(Payment::count())->toBe(0);
});

it('refuses a coupon that has not started yet and says when it starts', function () {
    makeCoupon(['starts_at' => now()->addDays(3), 'ends_at' => now()->addWeeks(2)]);

    payFor($this->buyer, [$this->book], 'SAVE10')
        ->assertSessionHasErrors(['coupon_code' => 'This coupon starts on '.now()->addDays(3)->format('j M Y').'.']);
});

it('refuses a coupon that was switched off', function () {
    makeCoupon(['is_active' => false]);

    payFor($this->buyer, [$this->book], 'SAVE10')->assertSessionHasErrors(['coupon_code' => 'This coupon has been switched off.']);
});

it('refuses a used-up coupon', function () {
    makeCoupon(['usage_limit' => 1, 'used_count' => 1]);

    payFor($this->buyer, [$this->book], 'SAVE10')->assertSessionHasErrors(['coupon_code' => 'This coupon has been fully used.']);

    expect(Payment::count())->toBe(0);
});

it('refuses an order below the minimum and shows both amounts', function () {
    makeCoupon(['min_order_amount' => 1500]);

    payFor($this->buyer, [$this->book], 'SAVE10')
        ->assertSessionHasErrors(['coupon_code' => 'Spend at least Tk 1,500 to use this coupon. Your total is Tk 1,000.']);
});

it('accepts an order exactly at the minimum', function () {
    makeCoupon(['min_order_amount' => 1000]);

    payFor($this->buyer, [$this->book], 'SAVE10')->assertSessionHasNoErrors();

    expect(Payment::sole()->coupon_id)->not->toBeNull();
});

it('gives the last use to only one of two students', function () {
    $coupon = makeCoupon(['usage_limit' => 1]);
    $other = User::factory()->create();
    $second = Listing::factory()->create(['user_id' => $this->seller->id, 'price' => 400]);

    payFor($this->buyer, [$this->book], 'SAVE10')->assertSessionHasNoErrors();
    payFor($other, [$second], 'SAVE10')->assertSessionHasErrors('coupon_code');

    expect($coupon->fresh()->used_count)->toBe(1)
        ->and(Payment::count())->toBe(1);
});

it('counts a use once when the student starts the same checkout again', function () {
    $coupon = makeCoupon();

    payFor($this->buyer, [$this->book], 'SAVE10');
    payFor($this->buyer, [$this->book], 'SAVE10'); // replaces the open payment

    expect($coupon->fresh()->used_count)->toBe(1);
});

it('gives the use back when the payment fails or is cancelled', function () {
    $coupon = makeCoupon(['usage_limit' => 5]);
    payFor($this->buyer, [$this->book], 'SAVE10');
    $payment = Payment::sole();
    expect($coupon->fresh()->used_count)->toBe(1);

    $this->post(route('payments.fail'), ['tran_id' => $payment->tran_id, 'val_id' => 'FAKE-'.$payment->tran_id]);

    expect($payment->fresh()->status)->not->toBe(PaymentStatus::Initiated)
        ->and($coupon->fresh()->used_count)->toBe(0);
});

it('gives the use back when an unpaid checkout expires', function () {
    $coupon = makeCoupon(['usage_limit' => 5]);
    payFor($this->buyer, [$this->book], 'SAVE10');

    $this->travel(20)->minutes();
    app(CheckoutService::class)->releaseExpired();

    expect(Payment::sole()->status)->toBe(PaymentStatus::Expired)
        ->and($coupon->fresh()->used_count)->toBe(0);
});

it('keeps the use when the payment is paid', function () {
    $coupon = makeCoupon();
    payFor($this->buyer, [$this->book], 'SAVE10');
    $payment = Payment::sole();

    $this->post(route('payments.success'), ['tran_id' => $payment->tran_id, 'val_id' => 'FAKE-'.$payment->tran_id]);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($coupon->fresh()->used_count)->toBe(1)
        ->and(Order::sole()->status)->toBe(OrderStatus::Placed);
});

it('previews the discount and the new total on the checkout page', function () {
    makeCoupon();
    (new CartItem)->forceFill(['user_id' => $this->buyer->id, 'listing_id' => $this->book->id])->save();

    $this->actingAs($this->buyer)->get(route('checkout.show', ['coupon' => 'save10']))
        ->assertOk()->assertSee('Coupon SAVE10 applied')->assertSee('Tk 900')->assertSee('Tk 100');
});

it('explains on the checkout page why a coupon cannot be used', function () {
    makeCoupon(['min_order_amount' => 1500]);
    (new CartItem)->forceFill(['user_id' => $this->buyer->id, 'listing_id' => $this->book->id])->save();

    $this->actingAs($this->buyer)->get(route('checkout.show', ['coupon' => 'SAVE10']))
        ->assertOk()->assertSee('Spend at least Tk 1,500')->assertSee('Tk 1,000');
});
