<?php

use App\Models\CartItem;
use App\Models\User;

/* A hand-edited link (?x[]=1 instead of ?x=1) must never crash a page. */

it('survives array values in the address', function (string $path) {
    $student = User::factory()->create();
    CartItem::factory()->create(['user_id' => $student->id]);

    $this->actingAs($student)->get($path)->assertOk();
})->with([
    '/my-listings?show[]=sold', '/checkout?coupon[]=SAVE10', '/orders?tab[]=selling', '/offers?tab[]=selling', '/rentals?tab[]=lending',
    '/service-bookings?tab[]=providing', '/messages?tab[]=buying', '/notifications?filter[]=unread', '/wallet?page[]=2',
]);

it('survives array values on the public board', function () {
    expect($this->get('/?q[]=lamp&sort[]=x&min_price[]=1&per_page[]=2')->status())->toBeLessThan(500);
});
