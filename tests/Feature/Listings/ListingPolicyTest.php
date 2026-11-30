<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** F1: who may do what to a listing, in which status. */
function listingIn(string $status, User $owner): Listing
{
    return Listing::factory()->create(['user_id' => $owner->id, 'status' => $status]);
}

it('lets any student who is not suspended post a listing', function () {
    expect(Gate::forUser(User::factory()->create())->allows('create', Listing::class))->toBeTrue()
        ->and(Gate::forUser(User::factory()->suspended()->create())->allows('create', Listing::class))->toBeFalse()
        ->and(Gate::forUser(User::factory()->admin()->create())->allows('create', Listing::class))->toBeFalse();
});

it('shows live listings to everyone and hidden ones only to their owner', function (string $status, bool $public) {
    $owner = User::factory()->create();
    $listing = listingIn($status, $owner);

    expect(Gate::forUser($owner)->allows('view', $listing))->toBeTrue()
        ->and(Gate::forUser(User::factory()->create())->allows('view', $listing))->toBe($public)
        ->and(Gate::allows('view', $listing))->toBe($public); // guest
})->with([
    ['active', true], ['reserved', true], ['sold', true],
    ['withdrawn', false], ['expired', false], ['removed', false],
]);

it('lets only the owner change a listing, and only in the right status', function (string $ability, array $allowed) {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    foreach (['active', 'reserved', 'sold', 'withdrawn', 'expired', 'removed'] as $status) {
        $listing = listingIn($status, $owner);

        expect(Gate::forUser($owner)->allows($ability, $listing))->toBe(in_array($status, $allowed, true), "$ability on $status")
            ->and(Gate::forUser($stranger)->allows($ability, $listing))->toBeFalse();
    }
})->with([
    'update' => ['update', ['active', 'withdrawn', 'expired']],
    'withdraw' => ['withdraw', ['active']],
    'republish' => ['republish', ['withdrawn']],
    'renew' => ['renew', ['expired']], // active ones only in their last 3 days (ListingExpiryTest)
    'markSold' => ['markSold', ['active']],
    'delete' => ['delete', ['active', 'withdrawn', 'expired']],
]);

it('stops a suspended owner from editing or relisting, but lets them take a listing down', function () {
    $owner = User::factory()->suspended()->create();
    $gate = Gate::forUser($owner);

    expect($gate->allows('update', listingIn('active', $owner)))->toBeFalse()
        ->and($gate->allows('republish', listingIn('withdrawn', $owner)))->toBeFalse()
        ->and($gate->allows('withdraw', listingIn('active', $owner)))->toBeTrue()
        ->and($gate->allows('delete', listingIn('active', $owner)))->toBeTrue();
});
