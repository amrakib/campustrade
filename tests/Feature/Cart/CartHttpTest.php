<?php

use App\Models\CartItem;
use App\Models\Listing;
use App\Models\User;

/* F6: cart pages, adding/removing over HTTP, permissions and in-place fragments. */

beforeEach(function () {
    $this->buyer = User::factory()->create();
});

it('shows the cart grouped by seller with the total', function () {
    $aisha = User::factory()->create(['name' => 'Aisha Rahman']);
    $bilal = User::factory()->create(['name' => 'Bilal Hasan']);
    foreach ([[$aisha, 1800], [$bilal, 750]] as [$seller, $price]) {
        $this->buyer->cartItems()->create(['listing_id' => Listing::factory()->create(['user_id' => $seller->id, 'price' => $price])->id]);
    }

    $this->actingAs($this->buyer)->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Aisha Rahman')
        ->assertSee('Bilal Hasan')
        ->assertSee('Tk 2,550');
});

it('shows an empty state', function () {
    $this->actingAs($this->buyer)->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Your cart is empty.');
});

it('adds an item and redirects back with a message', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($this->buyer)->from(route('home'))
        ->post(route('cart.store'), ['listing_id' => $listing->id])
        ->assertRedirect(route('home'))
        ->assertSessionHas('status', 'Added to your cart.');

    expect($this->buyer->cartItems()->count())->toBe(1);
});

it('returns only fragments for in-place requests', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->post(route('cart.store'), ['listing_id' => $listing->id])
        ->assertOk()
        ->assertSee('id="cart-count"', false)
        ->assertSee('id="add-to-cart-'.$listing->id.'"', false)
        ->assertDontSee('<html', false);
});

it('answers a refused fragment request with 422 and the message', function () {
    $own = Listing::factory()->create(['user_id' => $this->buyer->id]);

    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->post(route('cart.store'), ['listing_id' => $own->id])
        ->assertStatus(422)
        ->assertSee("This is your own listing, so you can't add it to your cart.")
        ->assertDontSee('<html', false);

    expect($this->buyer->cartItems()->count())->toBe(0);
});

it("removes an item, and refuses another user's item", function () {
    $item = $this->buyer->cartItems()->create(['listing_id' => Listing::factory()->create()->id]);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->delete(route('cart.destroy', $item))->assertForbidden();
    expect(CartItem::find($item->id))->not->toBeNull();

    $this->actingAs($this->buyer)->from(route('cart.index'))
        ->delete(route('cart.destroy', $item))
        ->assertRedirect(route('cart.index'));
    expect(CartItem::find($item->id))->toBeNull();
});

it('returns the updated board when removing in place', function () {
    $item = $this->buyer->cartItems()->create(['listing_id' => Listing::factory()->create()->id]);

    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->delete(route('cart.destroy', $item))
        ->assertOk()
        ->assertSee('id="cart-board"', false)
        ->assertSee('Your cart is empty.')
        ->assertDontSee('<html', false);
});

it('sends guests to login', function () {
    $this->post(route('cart.store'), ['listing_id' => Listing::factory()->create()->id])
        ->assertRedirect(route('login'));
    $this->get(route('cart.index'))->assertRedirect(route('login'));
});

it('counts only sellers with items that can still be bought', function () {
    $live = Listing::factory()->create();
    $gone = Listing::factory()->create();
    $this->buyer->cartItems()->create(['listing_id' => $live->id]);
    $this->buyer->cartItems()->create(['listing_id' => $gone->id]);
    $gone->forceFill(['status' => 'sold'])->save();

    $this->actingAs($this->buyer)->get(route('cart.index'))
        ->assertOk()
        ->assertSee('1 item from 1 seller.');
});

it('answers a fragment add for a missing listing with 422, not a redirect', function () {
    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->post(route('cart.store'), ['listing_id' => 999999])
        ->assertStatus(422)
        ->assertSee('That listing no longer exists.')
        ->assertDontSee('<html', false);
});

it('treats removing an already-removed item in place as done', function () {
    $item = $this->buyer->cartItems()->create(['listing_id' => Listing::factory()->create()->id]);
    $id = $item->id;
    $item->delete();

    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->delete(route('cart.destroy', $id))
        ->assertOk()
        ->assertSee('id="cart-board"', false);
});

it('announces adds and removals for screen readers', function () {
    $listing = Listing::factory()->create(['price' => 1200]);

    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->post(route('cart.store'), ['listing_id' => $listing->id])
        ->assertSee('data-announce', false)
        ->assertSee('Added to your cart. 1 item in your cart.');

    $item = $this->buyer->cartItems()->first();
    $this->actingAs($this->buyer)->withHeader('X-Fragment', 'cart')
        ->delete(route('cart.destroy', $item))
        ->assertSee('Removed. Your cart is empty.');
});
