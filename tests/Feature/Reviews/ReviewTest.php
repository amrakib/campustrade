<?php

use App\Models\Listing;
use App\Models\Order;
use App\Models\Rental;
use App\Models\Review;
use App\Models\User;

/* F18 Reviews and trust score: the buyer of a completed order reviews its seller, once. */

beforeEach(function () {
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
});

function review(User $by, Order $order, array $data = ['rating' => 5, 'comment' => 'Smooth trade.'])
{
    return test()->actingAs($by)->post(route('orders.review', $order), $data);
}

it('lets the buyer review the seller of a completed order and updates the trust score', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');

    review($this->buyer, $order)->assertRedirect(route('orders.show', $order))->assertSessionHas('status');

    $review = Review::sole();
    expect($review->rating)->toBe(5)
        ->and($review->comment)->toBe('Smooth trade.')
        ->and($review->reviewer_id)->toBe($this->buyer->id)
        ->and($review->seller_id)->toBe($this->seller->id)
        ->and($review->reviewable_type)->toBe('order')
        ->and($review->reviewable_id)->toBe($order->id);

    // Bayesian: (5 x 3.5 + 5) / (5 + 1) = 3.75
    $seller = $this->seller->fresh();
    expect($seller->reviews_count)->toBe(1)->and($seller->trust_score)->toBe('3.75');
});

it('averages several reviews into the trust score', function () {
    review($this->buyer, orderBetween($this->buyer, $this->seller, 'completed'), ['rating' => 5]);
    $other = User::factory()->create();
    review($other, orderBetween($other, $this->seller, 'completed'), ['rating' => 3]);

    // (5 x 3.5 + 5 + 3) / (5 + 2) = 25.5 / 7
    expect($this->seller->fresh()->reviews_count)->toBe(2)->and($this->seller->fresh()->trust_score)->toBe('3.64');
});

it('accepts a rating without a comment', function () {
    review($this->buyer, orderBetween($this->buyer, $this->seller, 'completed'), ['rating' => 4]);

    expect(Review::sole()->comment)->toBeNull();
});

it('allows one review per order', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');

    review($this->buyer, $order);
    review($this->buyer, $order, ['rating' => 1])->assertSessionHasErrors('rating');

    expect(Review::count())->toBe(1)->and($this->seller->fresh()->trust_score)->toBe('3.75');
});

it('does not let the seller review themselves', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');

    review($this->seller, $order)->assertSessionHasErrors('rating');

    expect(Review::count())->toBe(0);
});

it('waits until the order is complete', function (string $status) {
    $order = orderBetween($this->buyer, $this->seller, $status);

    review($this->buyer, $order)->assertSessionHasErrors('rating');

    expect(Review::count())->toBe(0);
})->with(['placed', 'confirmed', 'handed_over']);

it('keeps outsiders away from an order', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');

    review(User::factory()->create(), $order)->assertForbidden();

    expect(Review::count())->toBe(0);
});

it('stops a suspended student from reviewing', function () {
    $suspended = User::factory()->suspended()->create();
    $order = orderBetween($suspended, $this->seller, 'completed');

    review($suspended, $order)->assertSessionHasErrors('rating');

    expect(Review::count())->toBe(0);
});

it('rejects a missing or out-of-range rating and an over-long comment', function (array $data) {
    $order = orderBetween($this->buyer, $this->seller, 'completed');

    review($this->buyer, $order, $data)->assertSessionHasErrors();

    expect(Review::count())->toBe(0);
})->with([
    'missing' => [['comment' => 'Hi']],
    'zero' => [['rating' => 0]],
    'six' => [['rating' => 6]],
    'not a number' => [['rating' => 'great']],
    'long comment' => [['rating' => 4, 'comment' => str_repeat('a', 501)]],
]);

it('tells the seller about a new review', function () {
    review($this->buyer, orderBetween($this->buyer, $this->seller, 'completed'), ['rating' => 4]);

    $alert = $this->seller->notifications()->first();
    expect($alert->data['kind'])->toBe('review')
        ->and($alert->data['body'])->toBe('Rafi Buyer rated you 4 out of 5 for order '.Order::sole()->number.'.')
        ->and($alert->data['url'])->toBe('/sellers/'.$this->seller->id);
});

it('shows the review form to the buyer of a completed order only', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');

    $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertOk()->assertSee('Post review');
    $this->actingAs($this->seller)->get(route('orders.show', $order))->assertOk()->assertDontSee('Post review');
});

it('shows the posted review to both sides instead of the form', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');
    review($this->buyer, $order, ['rating' => 4, 'comment' => 'Great seller, on time.']);

    $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertOk()
        ->assertSee('Great seller, on time.')->assertSee('Your review')->assertDontSee('Post review');
    $this->actingAs($this->seller)->get(route('orders.show', $order))->assertOk()
        ->assertSee('Great seller, on time.')->assertSee('Rafi reviewed this order');
});

it('shows a seller page with the score and reviews, even to guests', function () {
    $order = orderBetween($this->buyer, $this->seller, 'completed');
    review($this->buyer, $order, ['rating' => 5, 'comment' => 'Would trade again.']);
    $this->post('/logout');

    $this->get(route('sellers.show', $this->seller))
        ->assertOk()->assertSee('Mehjabin')->assertSee('3.75')->assertSee('from 1 review')->assertSee('Would trade again.')->assertSee('Rafi');
});

it('says so when a seller has no reviews yet', function () {
    $this->get(route('sellers.show', $this->seller))->assertOk()->assertSee('No reviews yet');
});

it('hides admin accounts from the seller pages', function () {
    $this->get(route('sellers.show', User::factory()->admin()->create()))->assertNotFound();
});

it('links the seller name on a listing to their page', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id]);

    $this->get(route('listings.show', $listing))->assertOk()->assertSee(route('sellers.show', $this->seller), false);
});

// ---- Rentals -----------------------------------------------------------------------------------------------

/** A rental of the owner's camera that was returned and settled three days ago. */
function returnedRental(User $renter, User $owner, string $status = 'returned'): Rental
{
    $camera = Listing::factory()->forRent()->create(['user_id' => $owner->id, 'title' => 'DSLR camera']);
    $rental = Rental::factory()->between(today()->subDays(5)->toDateString(), today()->subDays(3)->toDateString());

    return ($status === 'returned' ? $rental->returned() : $rental)->create([
        'listing_id' => $camera->id, 'renter_id' => $renter->id, 'status' => $status,
    ]);
}

function reviewRental(User $by, Rental $rental, array $data = ['rating' => 5, 'comment' => 'Camera was perfect.'])
{
    return test()->actingAs($by)->post(route('rentals.review', $rental), $data);
}

it('lets the renter review the owner of a returned rental', function () {
    $rental = returnedRental($this->buyer, $this->seller);

    reviewRental($this->buyer, $rental)->assertRedirect(route('rentals.show', $rental))->assertSessionHas('status');

    $review = Review::sole();
    expect($review->reviewable_type)->toBe('rental')->and($review->reviewable_id)->toBe($rental->id)
        ->and($review->reviewer_id)->toBe($this->buyer->id)->and($review->seller_id)->toBe($this->seller->id)
        ->and($this->seller->fresh()->trust_score)->toBe('3.75')
        ->and($this->seller->notifications()->first()->data['body'])->toBe('Rafi Buyer rated you 5 out of 5 for the rental of DSLR camera.');
});

it('waits until the item is returned', function (string $status) {
    reviewRental($this->buyer, returnedRental($this->buyer, $this->seller, $status))->assertSessionHasErrors('rating');

    expect(Review::count())->toBe(0);
})->with(['confirmed', 'active']);

it('allows one review per rental, and only from the renter', function () {
    $rental = returnedRental($this->buyer, $this->seller);

    reviewRental($this->seller, $rental)->assertSessionHasErrors('rating');
    reviewRental($this->buyer, $rental);
    reviewRental($this->buyer, $rental, ['rating' => 1])->assertSessionHasErrors('rating');
    reviewRental(User::factory()->create(), $rental)->assertForbidden();

    expect(Review::count())->toBe(1);
});

it('shows the rental review form to the renter and the posted review to both sides', function () {
    $rental = returnedRental($this->buyer, $this->seller);

    $this->actingAs($this->buyer)->get(route('rentals.show', $rental))->assertOk()->assertSee('Post review');
    $this->actingAs($this->seller)->get(route('rentals.show', $rental))->assertOk()->assertDontSee('Post review');

    reviewRental($this->buyer, $rental, ['rating' => 4, 'comment' => 'Handy and on time.']);

    $this->actingAs($this->buyer)->get(route('rentals.show', $rental))->assertSee('Your review')->assertSee('Handy and on time.')->assertDontSee('Post review');
    $this->actingAs($this->seller)->get(route('rentals.show', $rental))->assertSee('Rafi reviewed this rental')->assertSee('Handy and on time.');
});
