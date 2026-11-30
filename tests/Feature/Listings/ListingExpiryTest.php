<?php

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Notifications\ListingExpiringSoon;
use Illuminate\Support\Facades\Notification;

/** F4: listings expire after 30 days, sellers are reminded 3 days before, and can renew in one click. */
beforeEach(function () {
    $this->seller = User::factory()->create();
});

function expiringListing(User $seller, array $attributes = []): Listing
{
    $listing = Listing::factory()->create(['user_id' => $seller->id, 'expires_at' => now()->addDays(2), ...$attributes]);
    ListingImage::factory()->create(['listing_id' => $listing->id, 'position' => 0]);

    return $listing;
}

// ---- Expiring ------------------------------------------------------------

it('expires active listings past 30 days and takes them off the board, but never reserved ones', function () {
    $old = expiringListing($this->seller, ['title' => 'Old desk lamp', 'expires_at' => now()->subMinute()]);
    $reserved = expiringListing($this->seller, ['expires_at' => now()->subMinute(), 'status' => 'reserved', 'reserved_until' => now()->addMinutes(10)]);
    $fresh = expiringListing($this->seller, ['expires_at' => now()->addDays(20)]);

    $this->artisan('listings:expire')->expectsOutputToContain('Expired 1 listing(s)')->assertSuccessful();

    expect($old->fresh()->status)->toBe(ListingStatus::Expired)
        ->and($reserved->fresh()->status)->toBe(ListingStatus::Reserved)
        ->and($fresh->fresh()->status)->toBe(ListingStatus::Active);
    $this->get(route('home'))->assertDontSee('Old desk lamp');
});

// ---- Reminding -----------------------------------------------------------

it('reminds the seller once, 3 days before a listing expires', function () {
    Notification::fake();
    $soon = expiringListing($this->seller);
    expiringListing($this->seller, ['expires_at' => now()->addDays(10)]);
    expiringListing($this->seller, ['status' => 'reserved', 'reserved_until' => now()->addMinutes(10)]);

    $this->artisan('listings:expire')->expectsOutputToContain('reminded 1')->assertSuccessful();
    $this->artisan('listings:expire')->expectsOutputToContain('reminded 0');

    Notification::assertSentToTimes($this->seller, ListingExpiringSoon::class, 1);
    Notification::assertSentTo($this->seller, ListingExpiringSoon::class, fn ($n) => $n->listing->is($soon));
    expect($soon->fresh()->expiry_reminded_at)->not->toBeNull();
});

// ---- Renewing ------------------------------------------------------------

it('renews an expired listing for another 30 days', function () {
    $this->freezeSecond();
    $listing = expiringListing($this->seller, ['status' => 'expired', 'expires_at' => now()->subDay(), 'expiry_reminded_at' => now()->subDays(4)]);

    $this->actingAs($this->seller)->from(route('listings.mine'))->post(route('listings.renew', $listing))
        ->assertRedirect(route('listings.mine'))->assertSessionHas('status', 'Renewed. It stays on the board for another 30 days.');

    $listing->refresh();
    expect($listing->status)->toBe(ListingStatus::Active)
        ->and($listing->expires_at->equalTo(now()->addDays(30)))->toBeTrue()
        ->and($listing->expiry_reminded_at)->toBeNull();
});

it('renews an active listing only once it is about to expire', function () {
    $soon = expiringListing($this->seller);
    $later = expiringListing($this->seller, ['expires_at' => now()->addDays(20)]);

    $this->actingAs($this->seller)->post(route('listings.renew', $soon));
    $this->actingAs($this->seller)->post(route('listings.renew', $later))->assertSessionHas('status', fn ($message) => $message !== 'Renewed. It stays on the board for another 30 days.');

    expect($soon->fresh()->expires_at->gt(now()->addDays(29)))->toBeTrue()
        ->and($later->fresh()->expires_at->lt(now()->addDays(21)))->toBeTrue();
});

it('lets nobody else renew, and stops a suspended seller renewing', function () {
    $listing = expiringListing($this->seller, ['status' => 'expired', 'expires_at' => now()->subDay()]);

    $this->actingAs(User::factory()->create())->post(route('listings.renew', $listing))->assertForbidden();
    $this->seller->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Spam'])->save();
    $this->actingAs($this->seller)->post(route('listings.renew', $listing));

    expect($listing->fresh()->status)->toBe(ListingStatus::Expired);
});

// ---- Seeing it -----------------------------------------------------------

it('shows the reminder on the My listings link and a Renew button on the listing', function () {
    $listing = expiringListing($this->seller);
    $this->artisan('listings:expire');

    $this->actingAs($this->seller)->get(route('home'))->assertSee('1 listing to renew');

    $this->actingAs($this->seller)->get(route('listings.mine'))
        ->assertSee(route('listings.renew', $listing), false);
    $this->actingAs($this->seller)->get(route('listings.show', $listing))
        ->assertSee(route('listings.renew', $listing), false);

    expect($this->seller->unreadNotifications()->count())->toBe(0); // seen on My listings
});
