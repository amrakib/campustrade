<?php

use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Browser tests (Pest browser plugin) run the app in-process, so the same database reset works.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Browser');

// Concurrency tests commit real rows so a second DB session can see them: no RefreshDatabase.
pest()->extend(TestCase::class)->in('Concurrency');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * F8 test helper: a paid order from $buyer to $seller for one sold listing, in the given status.
 * The payment belongs to the buyer (OrderFactory alone would give it to someone else).
 *
 * @return Order
 */
function orderBetween(User $buyer, User $seller, string $status = 'placed')
{
    $payment = Payment::factory()->paid()->create(['user_id' => $buyer->id, 'subtotal' => 750, 'amount' => 750]);
    $listing = Listing::factory()->sold()->create(['user_id' => $seller->id, 'price' => 750]);
    $order = Order::factory()->create([
        'payment_id' => $payment->id,
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'subtotal' => 750,
        'status' => $status,
        'handed_over_at' => in_array($status, ['handed_over', 'completed'], true) ? now() : null,
        'handover_code' => $status === 'confirmed' ? '123456' : null, // F10: confirming gives the order its code
    ]);
    $order->items()->create(['listing_id' => $listing->id, 'title' => $listing->title, 'price' => 750]);

    return $order->fresh();
}

/** Sign a callback the way SSLCommerz does: md5 of the verify_key fields plus md5(store password), sorted by name. */
function sslcommerzSigned(array $fields, string $password = 'testpass'): array
{
    $signed = [...$fields, 'store_passwd' => md5($password)];
    ksort($signed);
    $fields['verify_key'] = implode(',', array_keys($fields));
    $fields['verify_sign'] = md5(implode('&', array_map(fn ($k, $v) => "{$k}={$v}", array_keys($signed), $signed)));

    return $fields;
}
