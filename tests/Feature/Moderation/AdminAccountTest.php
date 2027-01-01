<?php

use App\Models\Listing;
use App\Models\ServiceSlot;
use App\Models\User;
use Illuminate\Support\Facades\URL;

// Admins run the site; they don't trade on it. A refund would land in a wallet they can't withdraw from.

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('opens the admin pages when an admin signs in, and the board when a student does', function () {
    $this->actingAs($this->admin)->get('/dashboard')->assertRedirect(route('admin.home'));
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('home'));
});

it('does not let an admin buy, save, rent or book', function () {
    $sale = Listing::factory()->create();
    $this->actingAs($this->admin)->post(route('cart.store'), ['listing_id' => $sale->id]);
    $this->actingAs($this->admin)->post(route('wishlist.store', $sale))->assertForbidden();

    $rent = Listing::factory()->forRent()->create();
    $this->post(route('rentals.store', $rent), ['start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(2)->toDateString()])
        ->assertSessionHasErrors(['listing' => "Admin accounts can't rent. Use a student account."]);

    $slot = ServiceSlot::factory()->for(Listing::factory()->service())->create();
    $this->post(route('service-bookings.store', $slot->listing), ['session' => $slot->id.':'.now()->next($slot->day_of_week)->toDateString()]);

    $this->assertDatabaseEmpty('cart_items');
    $this->assertDatabaseEmpty('rentals');
    $this->assertDatabaseEmpty('service_bookings');
});

it('shows an admin no student links', function () {
    $sale = Listing::factory()->create();

    $this->actingAs($this->admin)->get('/')->assertOk()
        ->assertSee(route('admin.reports.index'))
        ->assertDontSee(route('listings.create'))->assertDontSee(route('cart.index'))->assertDontSee(route('orders.index'));
    $this->get(route('listings.show', $sale))->assertOk()->assertSee("Admin accounts can't trade")->assertDontSee('Add to cart')->assertDontSee('Save to wishlist');
    $this->get(route('profile.edit'))->assertOk()->assertDontSee('See your public page');
});

it('confirms in words that the email is verified', function () {
    $user = User::factory()->unverified()->create();
    $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($user)->followingRedirects()->get($link)->assertOk()->assertSee('Your email is confirmed.');
});
