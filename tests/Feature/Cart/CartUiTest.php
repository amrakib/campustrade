<?php

use App\Models\Listing;
use App\Models\User;

/* F6: the cart button on the landing board and the navbar cart count. */

it('shows Add to cart on sale plates for students', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())->get('/')
        ->assertOk()
        ->assertSee('id="add-to-cart-'.$listing->id.'"', false)
        ->assertSee('Add to cart');
});

it('shows Log in to buy for guests', function () {
    Listing::factory()->create();

    $this->get('/')->assertOk()->assertSee('Log in to buy');
});

it('shows In cart for items already added', function () {
    $buyer = User::factory()->create();
    $listing = Listing::factory()->create();
    $buyer->cartItems()->create(['listing_id' => $listing->id]);

    $this->actingAs($buyer)->get('/')->assertOk()->assertSee('In cart');
});

it('does not show the button on rent or service plates', function () {
    $rent = Listing::factory()->forRent()->create();
    $service = Listing::factory()->service()->create();

    $this->actingAs(User::factory()->create())->get('/')
        ->assertOk()
        ->assertDontSee('id="add-to-cart-'.$rent->id.'"', false)
        ->assertDontSee('id="add-to-cart-'.$service->id.'"', false);
});

it('shows the cart count in the navbar', function () {
    $buyer = User::factory()->create();
    foreach (Listing::factory()->count(2)->create() as $listing) {
        $buyer->cartItems()->create(['listing_id' => $listing->id]);
    }

    $this->actingAs($buyer)->get('/')
        ->assertOk()
        ->assertSee('id="cart-count"', false)
        ->assertSee('2<span class="sr-only"> items in cart</span>', false);
});

it('names the cart link with its count for screen readers', function () {
    $buyer = User::factory()->create();
    $buyer->cartItems()->create(['listing_id' => Listing::factory()->create()->id]);

    $this->actingAs($buyer)->get('/')
        ->assertOk()
        ->assertSee('<span class="sr-only">Your cart</span>', false)
        ->assertSee('<span class="sr-only"> item in cart</span>', false)
        ->assertDontSee('aria-label="Your cart"', false);
});

it('links each cart item to its listing page, unless the listing is no longer public', function () {
    $buyer = User::factory()->create();
    $open = Listing::factory()->create();
    $gone = Listing::factory()->expired()->create();
    $buyer->cartItems()->create(['listing_id' => $open->id]);
    $buyer->cartItems()->create(['listing_id' => $gone->id]);

    $this->actingAs($buyer)->get(route('cart.index'))
        ->assertOk()
        ->assertSee('href="'.route('listings.show', $open).'"', false)
        ->assertDontSee('href="'.route('listings.show', $gone).'"', false)
        ->assertSee($gone->title);
});
