<?php

use App\Enums\WantedRequestStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Models\WantedRequest;
use App\Notifications\WantedListingPosted;
use App\Services\ListingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/** F3: students post what they need; a matching new listing notifies them; requests close after 30 days. */
beforeEach(function () {
    Storage::fake('public');
    $this->books = Category::factory()->create(['name' => 'Textbooks', 'slug' => 'textbooks']);
    $this->student = User::factory()->create();
    $this->seller = User::factory()->create();
});

/** Post a sale listing through F1, which is what triggers matching. */
function postListing(User $seller, array $overrides = []): Listing
{
    return app(ListingService::class)->create($seller, [
        'type' => 'sale',
        'category_id' => Category::first()->id,
        'title' => 'Discrete Mathematics by Rosen',
        'description' => 'Seventh edition, a few notes in pencil.',
        'condition' => 'good',
        'price' => '900',
        'pickup_location' => 'Library',
        ...$overrides,
    ], [UploadedFile::fake()->image('cover.jpg')]);
}

function wantedBy(User $user, array $attributes = []): WantedRequest
{
    return WantedRequest::factory()->create([
        'user_id' => $user->id,
        'category_id' => Category::first()->id,
        'keywords' => 'discrete mathematics',
        'max_price' => 1000,
        ...$attributes,
    ]);
}

// ---- Posting -------------------------------------------------------------

it('lets a student post a wanted request that stays open for 30 days', function () {
    $this->freezeSecond();

    $this->actingAs($this->student)->post(route('wanted.store'), [
        'keywords' => 'Casio calculator',
        'category_id' => $this->books->id,
        'max_price' => '1,500',
    ])->assertRedirect(route('wanted.index'))->assertSessionHas('status', "Posted. We'll tell you when a matching listing appears.");

    $request = WantedRequest::sole();
    expect($request->user_id)->toBe($this->student->id)
        ->and($request->status)->toBe(WantedRequestStatus::Open)
        ->and($request->max_price)->toBe('1500.00')
        ->and($request->expires_at->equalTo(now()->addDays(30)))->toBeTrue();
});

it('needs keywords and refuses a bad category or price', function (array $form, string $field) {
    $this->actingAs($this->student)->post(route('wanted.store'), $form)->assertSessionHasErrors($field);
    expect(WantedRequest::count())->toBe(0);
})->with([
    'no keywords' => [['keywords' => ''], 'keywords'],
    'one letter' => [['keywords' => 'a'], 'keywords'],
    'unknown category' => [['keywords' => 'lamp', 'category_id' => 999999], 'category_id'],
    'price of zero' => [['keywords' => 'lamp', 'max_price' => '0'], 'max_price'],
]);

it('keeps guests out and stops suspended students posting', function () {
    $this->get(route('wanted.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->suspended()->create())
        ->post(route('wanted.store'), ['keywords' => 'lamp'])->assertForbidden();
});

// ---- Matching new listings -----------------------------------------------

it('notifies the requester when a matching listing is posted', function () {
    Notification::fake();
    $request = wantedBy($this->student);

    $listing = postListing($this->seller);

    Notification::assertSentTo($this->student, WantedListingPosted::class,
        fn ($n) => $n->wanted->is($request) && $n->listing->is($listing));
});

it('does not notify when the category, price or keywords do not fit', function (array $listing) {
    Notification::fake();
    wantedBy($this->student);

    postListing($this->seller, array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $listing));

    Notification::assertNothingSent();
})->with([
    'other category' => [['category_id' => fn () => Category::factory()->create()->id]],
    'above max price' => [['price' => '1500']],
    'other keywords' => [['title' => 'Desk lamp', 'description' => 'Warm light, adjustable arm.']],
]);

it('matches any category and any price when the request leaves them open', function () {
    Notification::fake();
    wantedBy($this->student, ['category_id' => null, 'max_price' => null]);

    postListing($this->seller, ['category_id' => Category::factory()->create()->id, 'price' => '5000']);

    Notification::assertSentTo($this->student, WantedListingPosted::class);
});

it('counts a rental by its daily rate against the maximum price', function () {
    Notification::fake();
    wantedBy($this->student, ['max_price' => 300]);

    postListing($this->seller, ['type' => 'rent', 'daily_rate' => '250', 'deposit_amount' => '2000', 'price' => null]);

    Notification::assertSentTo($this->student, WantedListingPosted::class);
});

it('never notifies about your own listing, or for closed and expired requests', function () {
    Notification::fake();
    wantedBy($this->seller);
    wantedBy($this->student, ['status' => 'closed']);
    wantedBy(User::factory()->create(), ['expires_at' => now()->subMinute()]);

    postListing($this->seller);

    Notification::assertNothingSent();
});

// ---- Seeing matches ------------------------------------------------------

it('shows my requests with the listings that match them, newest matches marked new', function () {
    wantedBy($this->student);
    postListing($this->seller); // sends the notification
    wantedBy(User::factory()->create(), ['keywords' => 'someone elses request']);

    $this->actingAs($this->student)->get(route('wanted.index'))
        ->assertOk()
        ->assertSee('discrete mathematics')
        ->assertSee('Discrete Mathematics by Rosen')
        ->assertSee('New')
        ->assertDontSee('someone elses request');

    expect($this->student->unreadNotifications()->count())->toBe(0); // seen now
});

it('shows a count of unseen matches on the Wanted link', function () {
    wantedBy($this->student);
    postListing($this->seller);

    $this->actingAs($this->student)->get(route('home'))
        ->assertSee(route('wanted.index'), false)
        ->assertSee('1 new match', false);
});

// ---- Closing -------------------------------------------------------------

it('lets the owner close a request, and only the owner', function () {
    $request = wantedBy($this->student);

    $this->actingAs($this->seller)->post(route('wanted.close', $request))->assertForbidden();
    $this->actingAs($this->student)->post(route('wanted.close', $request))
        ->assertRedirect(route('wanted.index'))->assertSessionHas('status', 'Request closed.');

    expect($request->fresh()->status)->toBe(WantedRequestStatus::Closed);
});

it('expires requests after 30 days with the scheduled command', function () {
    $old = wantedBy($this->student, ['expires_at' => now()->subMinute()]);
    $fresh = wantedBy($this->student, ['expires_at' => now()->addDay()]);

    $this->artisan('wanted:expire')->expectsOutput('Expired 1 wanted request(s).')->assertSuccessful();

    expect($old->fresh()->status)->toBe(WantedRequestStatus::Expired)
        ->and($fresh->fresh()->status)->toBe(WantedRequestStatus::Open);
});
