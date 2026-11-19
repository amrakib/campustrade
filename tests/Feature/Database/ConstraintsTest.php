<?php

use App\Enums\OrderStatus;
use App\Models\AdminAction;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Models\Wallet;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * Rules PostgreSQL enforces on its own, so they hold even if application code
 * has a bug. Failing writes run in DB::transaction() (a savepoint).
 */

function attempt(Closure $write): Closure
{
    return fn () => DB::transaction($write);
}

it('caps a listing at five images (F1)', function () {
    $listing = Listing::factory()->create();
    foreach (range(0, 4) as $position) {
        ListingImage::factory()->create(['listing_id' => $listing->id, 'position' => $position]);
    }

    expect(attempt(fn () => ListingImage::factory()->create(['listing_id' => $listing->id, 'position' => 5])))
        ->toThrow(QueryException::class, 'listing_images_position_range');
});

it('requires the fields that match a listing type', function () {
    expect(attempt(fn () => Listing::factory()->forRent()->create(['daily_rate' => null])))
        ->toThrow(QueryException::class, 'listings_fields_match_type');
    expect(attempt(fn () => Listing::factory()->create(['price' => null])))
        ->toThrow(QueryException::class, 'listings_fields_match_type');
});

it('finds listings with full-text search (F2)', function () {
    Listing::factory()->create(['title' => 'Casio scientific calculator', 'description' => 'Exam approved']);
    Listing::factory()->create(['title' => 'Desk lamp', 'description' => 'Warm light']);

    expect(Listing::active()->search('calculators')->pluck('title')->all())->toBe(['Casio scientific calculator']);
});

it('knows when a listing has an active order (F1)', function () {
    $item = OrderItem::factory()->create();
    $listing = $item->listing;

    expect($listing->hasActiveOrder())->toBeTrue();

    $item->order->transitionTo(OrderStatus::Cancelled);

    expect($listing->hasActiveOrder())->toBeFalse();
});

it('allows one student per service slot occurrence, until cancelled (F13)', function () {
    $booking = ServiceBooking::factory()->create();
    $again = fn () => ServiceBooking::factory()->create([
        'service_slot_id' => $booking->service_slot_id,
        'session_date' => $booking->session_date,
    ]);

    expect(attempt($again))->toThrow(QueryException::class, 'service_bookings_one_per_slot_date');

    $booking->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

    expect(DB::transaction($again))->toBeInstanceOf(ServiceBooking::class);
});

it('rejects a slot that ends before it starts', function () {
    expect(attempt(fn () => ServiceSlot::factory()->create(['start_time' => '15:00', 'end_time' => '14:00'])))
        ->toThrow(QueryException::class, 'service_slots_times_ordered');
});

it('never lets a wallet balance go negative (F20)', function () {
    $wallet = Wallet::factory()->create(['balance' => 100]);

    expect(attempt(fn () => $wallet->forceFill(['balance' => -1])->save()))
        ->toThrow(QueryException::class, 'wallets_balance_non_negative');
});

it('allows one review per transaction per reviewer (F18)', function () {
    $review = Review::factory()->create();

    expect(attempt(fn () => Review::factory()->create([
        'reviewable_id' => $review->reviewable_id,
        'reviewer_id' => $review->reviewer_id,
        'seller_id' => $review->seller_id,
    ])))->toThrow(QueryException::class, 'Unique violation');

    expect(attempt(fn () => Review::factory()->create(['rating' => 6])))
        ->toThrow(QueryException::class, 'reviews_rating_range');
});

it('recalculates the trust score as a Bayesian average (F18)', function () {
    $review = Review::factory()->create(['rating' => 5]);
    $seller = $review->seller;

    $seller->recalculateTrustScore();

    // (5 × 3.5 + 5) / (5 + 1) = 3.75
    expect($seller->trust_score)->toBe('3.75')->and($seller->reviews_count)->toBe(1);
});

it('keeps the admin audit log append-only (F19)', function () {
    $action = AdminAction::factory()->create();

    expect(attempt(fn () => $action->forceFill(['note' => 'edited'])->save()))
        ->toThrow(QueryException::class, 'append-only');
    expect(attempt(fn () => $action->delete()))
        ->toThrow(QueryException::class, 'append-only');
});

it('stores coupon codes in uppercase and enforces the usage limit (F15)', function () {
    $coupon = Coupon::factory()->create(['code' => ' welcome10 ']);

    expect($coupon->refresh()->code)->toBe('WELCOME10');
    expect(attempt(fn () => Coupon::factory()->create(['usage_limit' => 3, 'used_count' => 4])))
        ->toThrow(QueryException::class, 'coupons_usage_within_limit');
});

it('prevents a buyer from ordering from themselves', function () {
    $order = Order::factory()->create();

    expect(attempt(fn () => Order::factory()->create(['buyer_id' => $order->seller_id, 'seller_id' => $order->seller_id])))
        ->toThrow(QueryException::class, 'orders_buyer_is_not_seller');
});
