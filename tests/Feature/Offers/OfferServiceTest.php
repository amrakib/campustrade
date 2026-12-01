<?php

use App\Enums\OfferStatus;
use App\Exceptions\OfferRefusal;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use App\Services\OfferService;

/* F9: making, answering, withdrawing and expiring offers. */

beforeEach(function () {
    $this->offers = app(OfferService::class);
    $this->listing = Listing::factory()->create(['price' => 1500]);
    $this->seller = $this->listing->seller;
    $this->buyer = User::factory()->create();
});

it('lets a student offer below the price, open for 48 hours', function () {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);

    expect($offer->status)->toBe(OfferStatus::Pending)
        ->and($offer->amount)->toBe('1200.00')
        ->and($offer->buyer_id)->toBe($this->buyer->id)
        ->and($offer->expires_at->diffInMinutes(now()->addHours(48), true))->toBeLessThan(1);
});

it('refuses an offer at or above the listing price', function (int $poisha) {
    $this->offers->make($this->buyer, $this->listing, $poisha);
})->with([150000, 160000])->throws(OfferRefusal::class);

it('does not let the seller, an admin or a suspended student make an offer', function (string $who) {
    $user = match ($who) {
        'seller' => $this->seller,
        'admin' => User::factory()->admin()->create(),
        'suspended' => User::factory()->suspended()->create(),
    };

    $this->offers->make($user, $this->listing, 100000);
})->with(['seller', 'admin', 'suspended'])->throws(OfferRefusal::class);

it('takes offers only on active sale listings', function (string $kind) {
    $listing = match ($kind) {
        'rent' => Listing::factory()->forRent()->create(),
        'sold' => Listing::factory()->sold()->create(['price' => 1500]),
        'reserved' => Listing::factory()->reserved()->create(['price' => 1500]),
    };

    $this->offers->make($this->buyer, $listing, 100000);
})->with(['rent', 'sold', 'reserved'])->throws(OfferRefusal::class);

it('allows one open offer per buyer per listing', function () {
    $this->offers->make($this->buyer, $this->listing, 100000);

    $this->offers->make($this->buyer, $this->listing, 110000);
})->throws(OfferRefusal::class, 'already');

it('lets the seller accept, giving the buyer 48 hours to buy', function () {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);
    $this->travel(5)->hours();

    $offer = $this->offers->accept($offer, $this->seller);

    expect($offer->status)->toBe(OfferStatus::Accepted)
        ->and($offer->responded_at)->not->toBeNull()
        ->and($offer->expires_at->diffInMinutes(now()->addHours(48), true))->toBeLessThan(1);
});

it('lets the seller reject', function () {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);

    expect($this->offers->reject($offer, $this->seller)->status)->toBe(OfferStatus::Rejected);
});

it('lets the seller counter between the offer and the price', function () {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);

    $offer = $this->offers->counter($offer, $this->seller, 140000);

    expect($offer->status)->toBe(OfferStatus::Countered)
        ->and($offer->counter_amount)->toBe('1400.00');
});

it('refuses a counter at or below the offer, or at or above the price', function (int $poisha) {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);

    $this->offers->counter($offer, $this->seller, $poisha);
})->with([120000, 100000, 150000])->throws(OfferRefusal::class);

it('lets the buyer accept a counter at the counter price', function () {
    $offer = $this->offers->counter($this->offers->make($this->buyer, $this->listing, 120000), $this->seller, 140000);

    $offer = $this->offers->accept($offer, $this->buyer);

    expect($offer->status)->toBe(OfferStatus::Accepted)->and($offer->agreedAmount())->toBe('1400.00');
});

it('lets the buyer decline a counter or withdraw', function () {
    $countered = $this->offers->counter($this->offers->make($this->buyer, $this->listing, 120000), $this->seller, 140000);
    expect($this->offers->reject($countered, $this->buyer)->status)->toBe(OfferStatus::Rejected);

    $pending = $this->offers->make($this->buyer, $this->listing, 110000);
    expect($this->offers->withdraw($pending, $this->buyer)->status)->toBe(OfferStatus::Withdrawn);
});

it('does not let the wrong side answer', function () {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);

    $this->offers->accept($offer, $this->buyer); // a pending offer is the seller's to answer
})->throws(OfferRefusal::class);

it('refuses to act on an offer that expired or was already answered', function (string $state) {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);
    $state === 'expired' ? $this->travel(49)->hours() : $this->offers->withdraw($offer, $this->buyer);

    $this->offers->accept($offer, $this->seller);
})->with(['expired', 'withdrawn'])->throws(OfferRefusal::class);

it('stops the seller accepting once the listing is no longer on sale', function () {
    $offer = $this->offers->make($this->buyer, $this->listing, 120000);
    $this->listing->forceFill(['status' => 'sold'])->save();

    $this->offers->accept($offer, $this->seller);
})->throws(OfferRefusal::class);

it('expires overdue open and accepted offers', function () {
    $pending = Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => $this->buyer->id]);
    $accepted = Offer::factory()->accepted()->create(['listing_id' => $this->listing->id, 'buyer_id' => User::factory()->create()->id]);
    $fresh = Offer::factory()->create(['listing_id' => $this->listing->id, 'buyer_id' => User::factory()->create()->id, 'expires_at' => now()->addDays(3)]);
    $this->travel(49)->hours();

    expect($this->offers->expireDue())->toBe(2)
        ->and($pending->fresh()->status)->toBe(OfferStatus::Expired)
        ->and($accepted->fresh()->status)->toBe(OfferStatus::Expired)
        ->and($fresh->fresh()->status)->toBe(OfferStatus::Pending);
});

it('lets the buyer offer again once their old offer is past its 48 hours, even before the scheduler marks it', function () {
    $this->offers->make($this->buyer, $this->listing, 120000);
    $this->travel(49)->hours();

    $offer = $this->offers->make($this->buyer, $this->listing, 125000);

    expect($offer->status)->toBe(OfferStatus::Pending)
        ->and($this->listing->offers()->where('status', 'expired')->count())->toBe(1);
});

it('does not let the buyer accept a counter once the item is no longer on sale', function () {
    $offer = $this->offers->counter($this->offers->make($this->buyer, $this->listing, 120000), $this->seller, 140000);
    $this->listing->forceFill(['status' => 'sold'])->save();

    $this->offers->accept($offer, $this->buyer);
})->throws(OfferRefusal::class, 'no longer on sale');

it('tells a buyer with an agreed price to buy, not to withdraw', function () {
    $this->offers->accept($this->offers->make($this->buyer, $this->listing, 120000), $this->seller);

    $this->offers->make($this->buyer, $this->listing, 130000);
})->throws(OfferRefusal::class, 'agreed price');
