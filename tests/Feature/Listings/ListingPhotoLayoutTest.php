<?php

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** F1: photo order (the first is the cover) and framing (which part of a photo shows in a cropped frame). */
beforeEach(function () {
    Storage::fake('public');
    $this->seller = User::factory()->create();
    $this->category = Category::factory()->create();
});

function layoutForm(int $categoryId, array $overrides = []): array
{
    return [
        'type' => 'sale',
        'category_id' => $categoryId,
        'title' => 'Desk lamp',
        'description' => 'Warm light, adjustable arm.',
        'condition' => 'good',
        'price' => '450',
        'pickup_location' => 'Hall A',
        'photos' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.jpg')],
        ...$overrides,
    ];
}

it('starts every photo centred', function () {
    $image = ListingImage::factory()->create();

    expect($image->cropStyle())->toBe('object-position: 50% 50%');
});

it('posts photos in the chosen order with their framing', function () {
    $this->actingAs($this->seller)->post(route('listings.store'), layoutForm($this->category->id, [
        'photos' => [UploadedFile::fake()->image('first.jpg', 100, 100), UploadedFile::fake()->image('second.jpg', 300, 200)],
        'layout' => [
            ['ref' => 'n1', 'x' => 20, 'y' => 80],
            ['ref' => 'n0', 'x' => 50, 'y' => 50],
        ],
    ]))->assertSessionHasNoErrors();

    $images = Listing::sole()->images;
    $widthOf = fn ($image) => getimagesizefromstring(Storage::disk('public')->get($image->path))[0];
    expect($widthOf($images[0]))->toBe(300) // the second upload is now the cover
        ->and($widthOf($images[1]))->toBe(100)
        ->and($images[0]->cropStyle())->toBe('object-position: 20% 80%')
        ->and($images[1]->cropStyle())->toBe('object-position: 50% 50%');
});

it('keeps the upload order and centres photos when no layout is sent', function () {
    $listing = app(ListingService::class)->create($this->seller, layoutForm($this->category->id), layoutForm($this->category->id)['photos']);

    expect($listing->images->pluck('position')->all())->toBe([0, 1])
        ->and($listing->images->map->cropStyle()->unique()->all())->toBe(['object-position: 50% 50%']);
});

it('reorders kept photos, places new ones and reframes them when editing', function () {
    $listing = app(ListingService::class)->create($this->seller, layoutForm($this->category->id), [
        UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg'),
    ]);
    [$a, $b, $c] = $listing->images->all();

    $this->actingAs($this->seller)->put(route('listings.update', $listing), layoutForm($this->category->id, [
        'photos' => [UploadedFile::fake()->image('d.jpg')],
        'remove_photos' => [$b->id],
        'layout' => [
            ['ref' => "e{$c->id}", 'x' => 10, 'y' => 90],
            ['ref' => 'n0', 'x' => 50, 'y' => 30],
            ['ref' => "e{$a->id}", 'x' => 50, 'y' => 50],
        ],
    ]))->assertSessionHasNoErrors();

    $images = $listing->fresh()->images;
    expect($images)->toHaveCount(3)
        ->and($images[0]->path)->toBe($c->path)
        ->and($images[0]->cropStyle())->toBe('object-position: 10% 90%')
        ->and($images[1]->path)->toStartWith("listings/{$listing->id}/")
        ->and($images[1]->path)->not->toBeIn([$a->path, $c->path])
        ->and($images[1]->cropStyle())->toBe('object-position: 50% 30%')
        ->and($images[2]->path)->toBe($a->path)
        ->and($images->pluck('position')->all())->toBe([0, 1, 2]);
    Storage::disk('public')->assertMissing($b->path);
});

it('ignores layout entries for photos that are not part of this listing', function () {
    $other = app(ListingService::class)->create(User::factory()->create(), layoutForm($this->category->id), [UploadedFile::fake()->image('x.jpg')]);
    $listing = app(ListingService::class)->create($this->seller, layoutForm($this->category->id), [UploadedFile::fake()->image('a.jpg')]);

    $this->actingAs($this->seller)->put(route('listings.update', $listing), layoutForm($this->category->id, [
        'photos' => [],
        'layout' => [['ref' => 'e'.$other->images[0]->id, 'x' => 0, 'y' => 0], ['ref' => 'n7', 'x' => 0, 'y' => 0]],
    ]))->assertSessionHasNoErrors();

    expect($listing->fresh()->images)->toHaveCount(1)
        ->and($listing->fresh()->images[0]->cropStyle())->toBe('object-position: 50% 50%')
        ->and($other->fresh()->images)->toHaveCount(1);
});

it('saves a zoom with the framing and scales the photo around its focus point', function () {
    $this->actingAs($this->seller)->post(route('listings.store'), layoutForm($this->category->id, [
        'layout' => [['ref' => 'n0', 'x' => 30, 'y' => 60, 'z' => 150], ['ref' => 'n1', 'x' => 50, 'y' => 50]],
    ]))->assertSessionHasNoErrors();

    $images = Listing::sole()->images;
    expect($images[0]->cropStyle())->toBe('object-position: 30% 60%; transform: scale(1.5); transform-origin: 30% 60%')
        ->and($images[1]->cropStyle())->toBe('object-position: 50% 50%'); // no zoom sent: 100%
});

it('refuses a zoom outside 100 to 300 percent', function () {
    $this->actingAs($this->seller)->post(route('listings.store'), layoutForm($this->category->id, [
        'layout' => [['ref' => 'n0', 'x' => 50, 'y' => 50, 'z' => 50]],
    ]))->assertSessionHasErrors(['layout.0.z']);
});

it('refuses framing outside the photo', function () {
    $this->actingAs($this->seller)->post(route('listings.store'), layoutForm($this->category->id, [
        'layout' => [['ref' => 'n0', 'x' => 120, 'y' => -5]],
    ]))->assertSessionHasErrors(['layout.0.x', 'layout.0.y']);
});

it('shows each photo framed on the board and the listing page', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id]);
    ListingImage::factory()->create(['listing_id' => $listing->id, 'focus_x' => 25, 'focus_y' => 75]);

    $this->get(route('home'))->assertSee('object-position: 25% 75%', false);
    $this->get(route('listings.show', $listing))->assertSee('object-position: 25% 75%', false);
});

it('accepts prices typed with thousands commas', function () {
    $this->actingAs($this->seller)->post(route('listings.store'), layoutForm($this->category->id, ['price' => '1,250.50']))
        ->assertSessionHasNoErrors();

    expect(Listing::sole()->price)->toBe('1250.50');
});
