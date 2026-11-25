<?php

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->seller = User::factory()->create();
    $this->category = Category::factory()->create();
});

/** A valid form submission for the given type. */
function listingForm(string $type, int $categoryId, array $overrides = []): array
{
    return [
        'type' => $type,
        'category_id' => $categoryId,
        'title' => 'Scientific calculator',
        'description' => 'Barely used, all keys work.',
        'condition' => 'like_new',
        'price' => '950',
        'daily_rate' => '120',
        'deposit_amount' => '1500',
        'pickup_location' => 'Main gate',
        'photos' => [UploadedFile::fake()->image('front.jpg', 600, 600)],
        ...$overrides,
    ];
}

/** A listing owned by $seller with one photo. */
function postedListing(User $seller, array $attributes = []): Listing
{
    $listing = Listing::factory()->create(['user_id' => $seller->id, ...$attributes]);
    ListingImage::factory()->create(['listing_id' => $listing->id, 'position' => 0]);

    return $listing;
}

// ---- Posting -------------------------------------------------------------

it('sends guests to log in before posting', function () {
    $this->get(route('listings.create'))->assertRedirect(route('login'));
    $this->post(route('listings.store'), [])->assertRedirect(route('login'));
});

it('shows the posting form to students and refuses suspended ones', function () {
    $this->actingAs($this->seller)->get(route('listings.create'))
        ->assertOk()->assertSee('Post a listing')->assertSee($this->category->name);

    $this->actingAs(User::factory()->suspended()->create())->get(route('listings.create'))->assertForbidden();
});

it('posts a listing and opens its page', function () {
    $response = $this->actingAs($this->seller)->post(route('listings.store'), listingForm('sale', $this->category->id));

    $listing = Listing::sole();
    $response->assertRedirect(route('listings.show', $listing))->assertSessionHas('status', 'Your listing is live.');
    expect($listing->user_id)->toBe($this->seller->id)
        ->and($listing->images)->toHaveCount(1);
});

it('asks for the fields each type needs, with a clear message', function (string $type, array $overrides, string $field, string $message) {
    $this->actingAs($this->seller)
        ->post(route('listings.store'), listingForm($type, $this->category->id, $overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(Listing::count())->toBe(0);
})->with([
    'sale without price' => ['sale', ['price' => ''], 'price', 'Enter a price.'],
    'sale without condition' => ['sale', ['condition' => ''], 'condition', 'Choose the condition.'],
    'rent without daily rate' => ['rent', ['daily_rate' => ''], 'daily_rate', 'Enter a daily rate.'],
    'rent without deposit' => ['rent', ['deposit_amount' => ''], 'deposit_amount', 'Enter a deposit.'],
    'service without price' => ['service', ['price' => ''], 'price', 'Enter a price.'],
    'item without pickup spot' => ['sale', ['pickup_location' => ''], 'pickup_location', 'Say where on campus you can meet.'],
    'no title' => ['sale', ['title' => ''], 'title', 'Give your listing a title.'],
    'price of zero' => ['sale', ['price' => '0'], 'price', 'The price must be at least Tk 1.'],
    'three decimals' => ['sale', ['price' => '10.505'], 'price', 'Use at most two decimals (poisha).'],
    'no photos' => ['sale', ['photos' => []], 'photos', 'Add at least one photo.'],
    'unknown category' => ['sale', ['category_id' => 999999], 'category_id', 'Choose a category.'],
]);

it('lets a service skip the condition and pickup spot', function () {
    $this->actingAs($this->seller)
        ->post(route('listings.store'), listingForm('service', $this->category->id, ['condition' => '', 'pickup_location' => '']))
        ->assertSessionHasNoErrors();

    expect(Listing::sole()->condition)->toBeNull();
});

it('refuses more than five photos and photos that are too large or not images', function () {
    $six = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6));

    $this->actingAs($this->seller)
        ->post(route('listings.store'), listingForm('sale', $this->category->id, ['photos' => $six]))
        ->assertSessionHasErrors(['photos' => 'A listing can have up to 5 photos.']);

    $this->actingAs($this->seller)
        ->post(route('listings.store'), listingForm('sale', $this->category->id, [
            'photos' => [UploadedFile::fake()->image('huge.jpg')->size(2049)],
        ]))
        ->assertSessionHasErrors(['photos.0' => 'Each photo must be 2 MB or smaller.']);

    $this->actingAs($this->seller)
        ->post(route('listings.store'), listingForm('sale', $this->category->id, [
            'photos' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ]))
        ->assertSessionHasErrors(['photos.0' => 'Photos must be JPG, PNG or WebP images.']);
});

// ---- Listing page --------------------------------------------------------

it('shows a live listing to guests with its price and details', function () {
    $listing = postedListing($this->seller, ['title' => 'Desk lamp', 'price' => 450, 'pickup_location' => 'Hall A']);

    $this->get(route('listings.show', $listing))
        ->assertOk()->assertSee('Desk lamp')->assertSee('Tk 450')->assertSee('Hall A')
        ->assertDontSee('Edit listing');
});

it('hides withdrawn listings from everyone but their owner', function () {
    $listing = postedListing($this->seller, ['status' => 'withdrawn']);

    $this->get(route('listings.show', $listing))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertNotFound();
    $this->actingAs($this->seller)->get(route('listings.show', $listing))->assertOk()->assertSee('Withdrawn');
});

it('gives the owner the management actions instead of the cart button', function () {
    $listing = postedListing($this->seller);

    $this->actingAs($this->seller)->get(route('listings.show', $listing))
        ->assertSee('Edit listing')->assertSee('Withdraw')->assertSee('Mark as sold')
        ->assertDontSee('Add to cart');

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))
        ->assertSee('Add to cart')->assertDontSee('Edit listing');
});

it('links listing titles on the board to their page', function () {
    $listing = postedListing($this->seller, ['title' => 'Graph paper pad']);

    $this->get(route('home'))->assertSee(route('listings.show', $listing), false);
});

// ---- Editing -------------------------------------------------------------

it('lets only the owner open the edit form', function () {
    $listing = postedListing($this->seller);

    $this->actingAs(User::factory()->create())->get(route('listings.edit', $listing))->assertForbidden();
    $this->actingAs($this->seller)->get(route('listings.edit', $listing))->assertOk()->assertSee('Save changes');
});

it('sends the owner back with a reason when the listing is reserved or sold', function () {
    $listing = postedListing($this->seller, ['status' => 'reserved']);

    $this->actingAs($this->seller)->get(route('listings.edit', $listing))
        ->assertRedirect(route('listings.show', $listing))
        ->assertSessionHas('status', "Reserved and sold listings can't be edited.");
});

it('saves changes, removing and adding photos', function () {
    $listing = postedListing($this->seller);
    $old = $listing->images()->first();

    $this->actingAs($this->seller)
        ->put(route('listings.update', $listing), listingForm('sale', $this->category->id, [
            'title' => 'Scientific calculator (new battery)',
            'remove_photos' => [$old->id],
            'photos' => [UploadedFile::fake()->image('new.jpg')],
        ]))
        ->assertRedirect(route('listings.show', $listing))
        ->assertSessionHas('status', 'Your changes are saved.');

    $listing->refresh();
    expect($listing->title)->toBe('Scientific calculator (new battery)')
        ->and($listing->images()->pluck('id')->all())->not->toContain($old->id)
        ->and($listing->images()->count())->toBe(1);
});

it('keeps at least one photo and at most five when editing', function () {
    $listing = postedListing($this->seller);
    $only = $listing->images()->first();

    $this->actingAs($this->seller)
        ->put(route('listings.update', $listing), listingForm('sale', $this->category->id, ['remove_photos' => [$only->id], 'photos' => []]))
        ->assertSessionHasErrors(['photos' => 'Keep at least one photo.']);

    $five = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 5));
    $this->actingAs($this->seller)
        ->put(route('listings.update', $listing), listingForm('sale', $this->category->id, ['photos' => $five]))
        ->assertSessionHasErrors(['photos' => 'A listing can have up to 5 photos.']);
});

it('refuses another student saving changes', function () {
    $listing = postedListing($this->seller);

    $this->actingAs(User::factory()->create())
        ->put(route('listings.update', $listing), listingForm('sale', $this->category->id))
        ->assertForbidden();
});

it('explains when the listing was reserved before the changes were saved', function () {
    $listing = postedListing($this->seller, ['status' => 'reserved']);

    $this->actingAs($this->seller)
        ->put(route('listings.update', $listing), listingForm('sale', $this->category->id, ['photos' => []]))
        ->assertRedirect(route('listings.show', $listing))
        ->assertSessionHas('status', 'This listing changed while you were looking at it.');
});

// ---- Actions -------------------------------------------------------------

it('withdraws, puts back on sale and marks sold from the page', function () {
    $listing = postedListing($this->seller);
    $page = route('listings.show', $listing);

    $this->actingAs($this->seller)->from($page)->post(route('listings.withdraw', $listing))
        ->assertRedirect($page)->assertSessionHas('status', 'Listing withdrawn. Only you can see it now.');
    $this->actingAs($this->seller)->from($page)->post(route('listings.republish', $listing))
        ->assertRedirect($page)->assertSessionHas('status', 'Your listing is back on sale.');
    $this->actingAs($this->seller)->from($page)->post(route('listings.mark-sold', $listing))
        ->assertRedirect($page)->assertSessionHas('status', 'Marked as sold.');

    expect($listing->fresh()->status->value)->toBe('sold');
});

it('refuses another student pressing the action buttons', function () {
    $listing = postedListing($this->seller);

    $this->actingAs(User::factory()->create())->post(route('listings.withdraw', $listing))->assertForbidden();
    expect($listing->fresh()->status->value)->toBe('active');
});

it('deletes a listing and returns to My listings', function () {
    $listing = postedListing($this->seller);

    $this->actingAs($this->seller)->delete(route('listings.destroy', $listing))
        ->assertRedirect(route('listings.mine'))->assertSessionHas('status', 'Listing deleted.');

    expect(Listing::find($listing->id))->toBeNull();
});

it('explains why a listing with past orders cannot be deleted', function () {
    $order = orderBetween(User::factory()->create(), $this->seller, 'completed');
    $listing = $order->items()->first()->listing;
    $listing->forceFill(['status' => 'withdrawn'])->save();
    $page = route('listings.show', $listing);

    $this->actingAs($this->seller)->from($page)->delete(route('listings.destroy', $listing))
        ->assertRedirect($page)
        ->assertSessionHas('status', "This listing has past orders or rentals, so it can't be deleted. Withdraw it instead.");
});

// ---- My listings ---------------------------------------------------------

it('lists only my own listings, whatever their status', function () {
    postedListing($this->seller, ['title' => 'My bike', 'status' => 'withdrawn']);
    postedListing($this->seller, ['title' => 'My kettle', 'status' => 'sold']);
    postedListing(User::factory()->create(), ['title' => 'Someone else\'s chair']);

    $this->actingAs($this->seller)->get(route('listings.mine'))
        ->assertOk()->assertSee('My bike')->assertSee('My kettle')->assertDontSee('Someone else');
});

it('filters my listings by status and counts each group', function () {
    postedListing($this->seller, ['title' => 'Live lamp']);
    postedListing($this->seller, ['title' => 'Sold kettle', 'status' => 'sold']);
    postedListing($this->seller, ['title' => 'Hidden bike', 'status' => 'withdrawn']);
    postedListing($this->seller, ['title' => 'Old fan', 'status' => 'expired']);

    $this->actingAs($this->seller)->get(route('listings.mine', ['show' => 'hidden']))
        ->assertOk()->assertSee('Hidden bike')->assertSee('Old fan')->assertDontSee('Live lamp')->assertDontSee('Sold kettle')
        ->assertSeeInOrder(['All', '4', 'On sale', '1', 'Sold', '1', 'Hidden', '2']);

    $this->actingAs($this->seller)->get(route('listings.mine', ['show' => 'nonsense']))
        ->assertOk()->assertSee('Live lamp')->assertSee('Hidden bike');
});

it('invites a new seller to post their first listing', function () {
    $this->actingAs($this->seller)->get(route('listings.mine'))
        ->assertOk()->assertSee('Nothing posted yet.')->assertSee(route('listings.create'), false);
});
