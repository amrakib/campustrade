<?php

use App\Enums\ListingStatus;
use App\Exceptions\ListingChanged;
use App\Exceptions\ListingRefusal;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Rental;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->service = app(ListingService::class);
    $this->seller = User::factory()->create();
});

/** Valid details for a listing of the given type. */
function listingDetails(string $type = 'sale', array $overrides = []): array
{
    return [
        'category_id' => Category::factory()->create()->id,
        'type' => $type,
        'title' => 'Casio fx-991EX calculator',
        'description' => 'Works perfectly, comes with its cover.',
        'condition' => 'good',
        'price' => '1200',
        'daily_rate' => '150',
        'deposit_amount' => '2000',
        'pickup_location' => 'Library',
        ...$overrides,
    ];
}

function photos(int $count): array
{
    return array_map(fn ($i) => UploadedFile::fake()->image("photo{$i}.jpg", 800, 600), range(1, $count));
}

function sellerListing(User $seller, int $photoCount = 2, string $status = 'active'): Listing
{
    $listing = app(ListingService::class)->create($seller, listingDetails(), photos($photoCount));
    $listing->forceFill(['status' => $status])->save();

    return $listing->fresh('images');
}

it('creates an active listing for the seller with its photos in order and a 30-day expiry', function () {
    $this->freezeSecond();

    $listing = $this->service->create($this->seller, listingDetails(), photos(3));

    expect($listing->user_id)->toBe($this->seller->id)
        ->and($listing->status)->toBe(ListingStatus::Active)
        ->and($listing->expires_at->equalTo(now()->addDays(30)))->toBeTrue()
        ->and($listing->images->pluck('position')->all())->toBe([0, 1, 2]);

    foreach ($listing->images as $image) {
        Storage::disk('public')->assertExists($image->path);
        expect($image->path)->toStartWith("listings/{$listing->id}/");
    }
});

it('keeps only the fields that belong to the listing type', function () {
    $rent = $this->service->create($this->seller, listingDetails('rent'), photos(1));
    $service = $this->service->create($this->seller, listingDetails('service'), photos(1));
    $sale = $this->service->create($this->seller, listingDetails('sale'), photos(1));

    expect($rent->price)->toBeNull()
        ->and($rent->daily_rate)->toBe('150.00')
        ->and($rent->deposit_amount)->toBe('2000.00')
        ->and($service->condition)->toBeNull()
        ->and($service->daily_rate)->toBeNull()
        ->and($service->price)->toBe('1200.00')
        ->and($sale->daily_rate)->toBeNull()
        ->and($sale->deposit_amount)->toBeNull();
});

it('updates the details, removes chosen photos from storage and adds new ones after the kept ones', function () {
    $listing = sellerListing($this->seller, 3);
    [$first, $second, $third] = $listing->images->all();

    $updated = $this->service->update($listing, $this->seller,
        ['title' => 'Casio calculator, barely used', 'price' => '1000'] + listingDetails(),
        removeImageIds: [$second->id],
        newPhotos: photos(1),
    );

    expect($updated->title)->toBe('Casio calculator, barely used')
        ->and($updated->price)->toBe('1000.00')
        ->and($updated->images)->toHaveCount(3)
        ->and($updated->images->pluck('position')->all())->toBe([0, 1, 2])
        ->and($updated->images[0]->path)->toBe($first->path)
        ->and($updated->images[1]->path)->toBe($third->path);

    Storage::disk('public')->assertMissing($second->path);
    Storage::disk('public')->assertExists($updated->images[2]->path);
});

it('never changes the type of a posted listing', function () {
    $listing = sellerListing($this->seller);

    $updated = $this->service->update($listing, $this->seller, listingDetails('service'));

    expect($updated->type->value)->toBe('sale');
});

it('ignores photo ids that belong to another listing', function () {
    $listing = sellerListing($this->seller, 1);
    $other = sellerListing(User::factory()->create(), 1);

    $this->service->update($listing, $this->seller, listingDetails(), removeImageIds: [$other->images[0]->id]);

    expect($other->images()->count())->toBe(1);
});

it('withdraws, puts back on sale with a fresh expiry, and marks sold', function () {
    $this->freezeSecond();
    $listing = sellerListing($this->seller);

    expect($this->service->withdraw($listing, $this->seller)->status)->toBe(ListingStatus::Withdrawn);

    $this->travel(10)->days();
    $back = $this->service->republish($listing, $this->seller);
    expect($back->status)->toBe(ListingStatus::Active)
        ->and($back->expires_at->equalTo(now()->addDays(30)))->toBeTrue();

    expect($this->service->markSold($listing, $this->seller)->status)->toBe(ListingStatus::Sold);
});

it('refuses an action the listing has moved past, with a friendly message', function () {
    $listing = sellerListing($this->seller);
    Listing::whereKey($listing->id)->update(['status' => 'reserved']); // a buyer started paying meanwhile

    expect(fn () => $this->service->withdraw($listing, $this->seller))
        ->toThrow(ListingChanged::class, 'This listing changed while you were looking at it.')
        ->and(fn () => $this->service->update($listing, $this->seller, listingDetails()))
        ->toThrow(ListingChanged::class);

    expect($listing->fresh()->status)->toBe(ListingStatus::Reserved);
});

it('refuses another student acting on the listing', function () {
    $listing = sellerListing($this->seller);

    expect(fn () => $this->service->markSold($listing, User::factory()->create()))->toThrow(ListingChanged::class);
});

it('deletes a listing that was never ordered, with its photo files', function () {
    $listing = sellerListing($this->seller, 2);
    $paths = $listing->images->pluck('path');

    $this->service->delete($listing, $this->seller);

    expect(Listing::find($listing->id))->toBeNull();
    $paths->each(fn ($path) => Storage::disk('public')->assertMissing($path));
});

it('refuses to delete a listing with an active order', function () {
    $order = orderBetween(User::factory()->create(), $this->seller, 'placed');
    $listing = $order->items()->first()->listing;
    $listing->forceFill(['status' => 'active'])->save(); // e.g. relisted by mistake; the order still holds it

    expect(fn () => $this->service->delete($listing, $this->seller))
        ->toThrow(ListingRefusal::class, 'This listing has an active order, so it can\'t be deleted.');

    expect(Listing::find($listing->id))->not->toBeNull();
});

it('refuses to delete a listing with past orders or rentals and suggests withdrawing it', function () {
    $order = orderBetween(User::factory()->create(), $this->seller, 'cancelled');
    $ordered = $order->items()->first()->listing;
    $ordered->forceFill(['status' => 'active'])->save();

    $rented = Listing::factory()->forRent()->create(['user_id' => $this->seller->id]);
    Rental::factory()->cancelled()->create(['listing_id' => $rented->id]);

    foreach ([$ordered, $rented] as $listing) {
        expect(fn () => $this->service->delete($listing, $this->seller))
            ->toThrow(ListingRefusal::class, 'This listing has past orders or rentals, so it can\'t be deleted. Withdraw it instead.');
    }
});
