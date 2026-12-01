<?php

use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;

/* F9: the offer form on a listing, the offers page, the navbar badge and the HTTP actions. */

beforeEach(function () {
    $this->listing = Listing::factory()->create(['price' => 1500]);
    $this->seller = $this->listing->seller;
    $this->buyer = User::factory()->create();
});

it('shows the offer form to a student, not to a guest or the seller', function () {
    $this->actingAs($this->buyer)->get(route('listings.show', $this->listing))
        ->assertOk()->assertSee('Make an offer')->assertSee('name="amount"', false);

    $this->post('/logout');
    $this->get(route('listings.show', $this->listing))->assertOk()->assertDontSee('name="amount"', false);

    $this->actingAs($this->seller)->get(route('listings.show', $this->listing))->assertOk()->assertDontSee('name="amount"', false);
});

it('tells the seller how many offers are waiting on the listing', function () {
    Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);

    $this->actingAs($this->seller)->get(route('listings.show', $this->listing))
        ->assertOk()->assertSee('1 offer waiting');
});

it('shows the buyer their offer and its state instead of the form', function () {
    Offer::factory()->countered()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200, 'counter_amount' => 1400]);

    $this->actingAs($this->buyer)->get(route('listings.show', $this->listing))
        ->assertOk()->assertSee('The seller countered')->assertSee('Tk 1,400')->assertDontSee('name="amount"', false);
});

it('accepts an amount typed with commas', function () {
    $this->actingAs($this->buyer)->from(route('listings.show', $this->listing))
        ->post(route('offers.store', $this->listing), ['amount' => '1,200'])
        ->assertRedirect(route('listings.show', $this->listing))->assertSessionHasNoErrors();

    expect($this->listing->offers()->sole())->amount->toBe('1200.00')->buyer_id->toBe($this->buyer->id);
});

it('rejects an offer at the listing price with a field error', function () {
    $this->actingAs($this->buyer)->from(route('listings.show', $this->listing))
        ->post(route('offers.store', $this->listing), ['amount' => '1500'])
        ->assertSessionHasErrors('amount');

    expect($this->listing->offers()->count())->toBe(0);
});

it('lists offers on my listings and my own offers in two tabs', function () {
    Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);

    $this->actingAs($this->seller)->get(route('offers.index', ['tab' => 'selling']))
        ->assertOk()->assertSee($this->listing->title)->assertSee('Accept')->assertSee('Counter');

    $this->actingAs($this->buyer)->get(route('offers.index'))
        ->assertOk()->assertSee($this->listing->title)->assertSee('Withdraw');
});

it('counts offers waiting on me in the navbar', function () {
    Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);

    $this->actingAs($this->seller)->get('/')->assertOk()->assertSee('1 offer waiting for you');
    $this->actingAs($this->buyer)->get('/')->assertOk()->assertDontSee('offer waiting for you</span>', false); // no count read out (the label also sits in data-label)
});

it('lets the seller accept and counter over HTTP', function () {
    $offer = Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);

    $this->actingAs($this->seller)->post(route('offers.counter', $offer), ['amount' => '1,400'])->assertRedirect();
    expect($offer->fresh())->status->toBe(OfferStatus::Countered)->counter_amount->toBe('1400.00');

    $this->actingAs($this->buyer)->post(route('offers.accept', $offer))->assertRedirect()->assertSessionHas('status');
    expect($offer->fresh()->status)->toBe(OfferStatus::Accepted);
});

it('turns a stale answer into a message, not an error', function () {
    $offer = Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);
    $offer->forceFill(['status' => 'withdrawn'])->save();

    $this->actingAs($this->seller)->post(route('offers.accept', $offer))
        ->assertRedirect()->assertSessionHas('status', 'This offer has already been answered or has expired.');
});

it('does not let outsiders touch an offer', function () {
    $offer = Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);

    $this->actingAs(User::factory()->create())->post(route('offers.accept', $offer))->assertForbidden();
    expect($offer->fresh()->status)->toBe(OfferStatus::Pending);
});

it('does not count offers on a listing that is no longer on sale as waiting', function () {
    Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);
    $this->listing->forceFill(['status' => 'sold'])->save();

    $this->actingAs($this->seller)->get('/')->assertOk()->assertDontSee('offer waiting for you</span>', false);
    $this->actingAs($this->seller)->get(route('listings.show', $this->listing))->assertOk()->assertDontSee('waiting for your answer');
});

it('keeps money maths out of the offer form and keeps a failed counter amount', function () {
    $this->actingAs($this->buyer)->get(route('listings.show', $this->listing))
        ->assertOk()->assertSee('placeholder="Your price"', false);

    $offer = Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id, 'amount' => 1200]);
    $this->actingAs($this->seller)->from(route('offers.index', ['tab' => 'selling']))
        ->post(route('offers.counter', $offer), ['amount' => '1600'])->assertSessionHasErrors('amount', null, "counter-{$offer->id}");
    $this->actingAs($this->seller)->get(route('offers.index', ['tab' => 'selling']))->assertSee('value="1600"', false);
});
