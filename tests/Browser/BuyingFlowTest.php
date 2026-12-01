<?php

use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use App\Services\OfferService;

/* End to end in a real browser (Pest browser plugin, Playwright): the flows that need JavaScript and several pages. */

beforeEach(function () {
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
    $this->listing = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Desk lamp', 'price' => 1200]);
});

it('opens the main pages with no JavaScript errors, on desktop and phone', function () {
    visit(['/', '/listings/'.$this->listing->id, '/login', '/register'])->assertNoJavaScriptErrors();
    visit('/')->on()->mobile()->assertNoJavaScriptErrors()->assertSee('Desk lamp');

    $this->actingAs($this->buyer);
    visit(['/cart', '/orders', '/offers', '/my-listings', '/wanted', '/listings/create', '/listings/'.$this->listing->id])->assertNoJavaScriptErrors();
});

// shortcut: stops at the review page; pressing Pay hangs the plugin's in-process server. Paying is covered by
// tests/Feature/Checkout and PaymentCallback tests; extend this once the plugin handles that redirect.
it('adds to cart in place and reaches the checkout review with the right total', function () {
    $this->actingAs($this->buyer);

    visit('/listings/'.$this->listing->id)
        ->press('Add to cart')
        ->assertSee('In cart');

    visit('/cart')
        ->assertSee('Desk lamp')
        ->click('Checkout')
        ->assertPathIs('/checkout')
        ->assertSee('Tk 1,200')
        ->assertSee('Mehjabin Seller')
        ->assertNoJavaScriptErrors();
});

it('agrees a price by offer and counter, and the cart charges it', function () {
    $this->actingAs($this->buyer);

    visit('/listings/'.$this->listing->id)
        ->click('Make an offer')
        ->type('#offer-amount', '900')
        ->press('Send offer')
        ->assertSee('Your offer: Tk 900');

    app(OfferService::class)->counter(Offer::sole(), $this->seller, 105000);

    visit('/listings/'.$this->listing->id)
        ->assertSee('countered with Tk 1,050')
        ->click('#my-offer .btn-marigold')
        ->assertSee('Agreed at Tk 1,050');

    visit('/listings/'.$this->listing->id)->press('Add to cart')->assertSee('In cart');
    visit('/cart')->assertSee('Your offer')->assertSee('Tk 1,050')->assertNoJavaScriptErrors();
});

it('shows the buyer the handover code, and takes only the right one from the seller', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed'); // code 123456

    $this->actingAs($this->buyer);
    visit('/orders/'.$order->number)->assertSee('Your handover code')->assertSee('123 456');

    $this->actingAs($this->seller);
    visit('/orders/'.$order->number)
        ->assertDontSee('123 456')
        ->type('#code', '000000')
        ->press('Confirm handover')
        ->assertSee('4 tries left')
        ->type('#code', '123 456')
        ->press('Confirm handover')
        ->assertSee('Handover confirmed')
        ->assertNoJavaScriptErrors();

    expect($order->fresh()->status->value)->toBe('handed_over');
});

it('asks a question and the seller answers it', function () {
    $this->actingAs($this->buyer);
    visit('/listings/'.$this->listing->id)
        ->type('#question-body', 'Does it come with a bulb?')
        ->press('Ask')
        ->assertSee('Question posted.')
        ->assertSee('Does it come with a bulb?');

    $this->actingAs($this->seller);
    visit('/listings/'.$this->listing->id)
        ->type('textarea[name="answer"]', 'Yes, a warm white one.')
        ->press('Save answer')
        ->assertSee('Answer saved.')
        ->assertSee('Yes, a warm white one.')
        ->assertNoJavaScriptErrors();
});
