<?php

use App\Enums\ListingStatus;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\CheckoutService;
use App\Services\PaymentCallbackService;
use App\Services\WishlistService;
use Illuminate\Support\Facades\DB;

/* F14: save listings; a price drop (old and new price shown) or a sale of a saved one notifies the saver. */

beforeEach(function () {
    $this->seller = User::factory()->create(['name' => 'Tanvir Seller']);
    $this->fan = User::factory()->create(['name' => 'Sadia Fan']);
    $this->other = User::factory()->create(['name' => 'Rafiq Other']);
    $this->camera = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Used calculator', 'price' => 1200]);
});

/** The alert texts a student has received. */
function alertsOf(User $user): array
{
    return $user->notifications()->get()->map(fn ($n) => $n->data['body'] ?? '')->all();
}

it('lets a student save a listing and shows it on the wishlist page', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera))->assertRedirect();

    expect(Wishlist::where('user_id', $this->fan->id)->where('listing_id', $this->camera->id)->count())->toBe(1);

    $this->actingAs($this->fan)->get(route('wishlist.index'))
        ->assertOk()->assertSee('Used calculator')->assertSee('Tk 1,200');
});

it('saves a listing only once, however often the button is pressed', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera))->assertSessionHas('status');

    expect(Wishlist::count())->toBe(1);
});

it('keeps each wishlist private', function () {
    app(WishlistService::class)->save($this->fan, $this->camera); // not over HTTP: the "Saved" message would name the item

    $this->actingAs($this->other)->get(route('wishlist.index'))
        ->assertOk()->assertDontSee('Used calculator')->assertSee('Nothing saved yet');
});

it('removes a saved listing', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));
    $this->actingAs($this->fan)->delete(route('wishlist.destroy', $this->camera))->assertRedirect();

    expect(Wishlist::count())->toBe(0);
});

it('does not let the seller save their own listing', function () {
    $this->actingAs($this->seller)->post(route('wishlist.store', $this->camera))->assertForbidden();

    expect(Wishlist::count())->toBe(0);
});

it('does not let anybody save a sold or withdrawn listing', function () {
    $sold = Listing::factory()->create(['status' => ListingStatus::Sold]);
    $withdrawn = Listing::factory()->create(['status' => ListingStatus::Withdrawn]);

    $this->actingAs($this->fan)->post(route('wishlist.store', $sold))->assertForbidden();
    $this->actingAs($this->fan)->post(route('wishlist.store', $withdrawn))->assertForbidden();

    expect(Wishlist::count())->toBe(0);
});

it('sends a guest to log in instead of saving', function () {
    $this->post(route('wishlist.store', $this->camera))->assertRedirect(route('login'));
    $this->get(route('wishlist.index'))->assertRedirect(route('login'));
});

it('shows Save, Saved and Log in on the listing page for the right people', function () {
    $this->get(route('listings.show', $this->camera))->assertOk()->assertSee('Log in to save this');

    $this->actingAs($this->fan)->get(route('listings.show', $this->camera))->assertOk()->assertSee('Save to wishlist');

    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));
    $this->actingAs($this->fan)->get(route('listings.show', $this->camera))->assertOk()->assertSee('remove from wishlist');

    $this->actingAs($this->seller)->get(route('listings.show', $this->camera))->assertOk()
        ->assertDontSee('Save to wishlist')->assertDontSee('remove from wishlist');
});

it('notifies a student when a saved listing drops in price, showing the old and the new price', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));

    $this->camera->update(['price' => 950]);

    $alerts = alertsOf($this->fan);
    expect($alerts)->toHaveCount(1)
        ->and($alerts[0])->toContain('Used calculator')->toContain('Tk 1,200')->toContain('Tk 950');
});

it('tells every student who saved it, and nobody else', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));
    $this->actingAs($this->other)->post(route('wishlist.store', $this->camera));
    $stranger = User::factory()->create();

    $this->camera->update(['price' => 1000]);

    expect(alertsOf($this->fan))->toHaveCount(1)
        ->and(alertsOf($this->other))->toHaveCount(1)
        ->and(alertsOf($stranger))->toBeEmpty()
        ->and(alertsOf($this->seller))->toBeEmpty();
});

it('says nothing when the price goes up, stays the same, or another field changes', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));

    $this->camera->update(['price' => 1500]);              // up
    $this->camera->update(['price' => 1500]);              // same
    $this->camera->update(['title' => 'Casio calculator']); // something else

    expect(alertsOf($this->fan))->toBeEmpty();
});

it('says nothing about a price change on a listing that is no longer for sale', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));
    $this->camera->forceFill(['status' => ListingStatus::Withdrawn])->save();

    $this->camera->update(['price' => 500]);

    expect(alertsOf($this->fan))->toBeEmpty();
});

it('announces the daily rate of a rental when it drops', function () {
    $tent = Listing::factory()->forRent()->create(['user_id' => $this->seller->id, 'title' => 'Camping tent', 'daily_rate' => 300, 'deposit_amount' => 1000]);
    $this->actingAs($this->fan)->post(route('wishlist.store', $tent));

    $tent->update(['daily_rate' => 250]);

    expect(alertsOf($this->fan)[0])->toContain('Camping tent')->toContain('Tk 300')->toContain('Tk 250');
});

it('notifies a student when a saved listing is sold', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));

    $this->camera->forceFill(['status' => ListingStatus::Sold])->save();

    expect(alertsOf($this->fan))->toHaveCount(1)
        ->and(alertsOf($this->fan)[0])->toContain('Used calculator')->toContain('sold');
});

it('sends one alert per event and does not alert again for a later edit of a sold listing', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));

    $this->camera->forceFill(['status' => ListingStatus::Sold])->save();
    $this->camera->update(['description' => 'Now with a case']);

    expect(alertsOf($this->fan))->toHaveCount(1);
});

it('links the alert to the listing', function () {
    $this->actingAs($this->fan)->post(route('wishlist.store', $this->camera));

    $this->camera->update(['price' => 900]);

    expect(json_encode($this->fan->notifications()->first()->data))->toContain('listings\/'.$this->camera->id);
});

it('tells the savers, but not the buyer, when the listing is bought through checkout', function () {
    app(WishlistService::class)->save($this->fan, $this->camera);
    app(WishlistService::class)->save($this->other, $this->camera);
    (new CartItem)->forceFill(['user_id' => $this->other->id, 'listing_id' => $this->camera->id])->save();
    $payment = app(CheckoutService::class)->start($this->other, [$this->camera->id], 120000);

    app(PaymentCallbackService::class)->handle($payment->tran_id, 'success', ['val_id' => 'FAKE-'.$payment->tran_id]);

    expect(alertsOf($this->fan))->toBe(['Used calculator was sold.'])
        ->and(alertsOf($this->other))->not->toContain('Used calculator was sold.');
});

it('sends no alert for a change that is rolled back', function () {
    app(WishlistService::class)->save($this->fan, $this->camera);

    rescue(fn () => DB::transaction(function () {
        $this->camera->update(['price' => 900]);
        throw new RuntimeException('something failed');
    }), report: false);

    expect(alertsOf($this->fan))->toBeEmpty();
});
