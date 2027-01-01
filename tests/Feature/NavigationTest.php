<?php

use App\Models\User;

/* The site menus and the pages a student lands on after signing in. */

test('signing in leads to the board', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertRedirect(route('home'));
});

test('the menus reach every page of a student and mark the current one', function () {
    $page = $this->actingAs(User::factory()->create())->get(route('rentals.index'))->assertOk();

    foreach (['recommendations', 'orders.index', 'offers.index', 'listings.mine', 'wanted.index', 'conversations.index', 'rentals.index',
        'service-bookings.index', 'wallet.show', 'profile.edit', 'wishlist.index', 'notifications.index', 'cart.index'] as $route) {
        $page->assertSee('href="'.route($route).'"', false);
    }

    $page->assertSee('href="'.route('rentals.index').'"  aria-current="page"', false)
        ->assertDontSee(route('admin.reports.index'));
});

test('an admin gets the admin pages instead of a wallet', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.coupons.index'))->assertOk()
        ->assertSee('href="'.route('admin.reports.index').'"', false)
        ->assertSee('href="'.route('admin.payouts.index').'"', false)
        ->assertDontSee('href="'.route('wallet.show').'"', false);
});

test('the profile page says in words what was saved', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->followingRedirects()->patch(route('profile.update'), ['name' => 'Rafi Ahmed', 'email' => $user->email])
        ->assertOk()->assertSee('Your details are saved.')->assertSee('Rafi Ahmed');
});
