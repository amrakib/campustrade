<?php

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\ListingView;
use App\Models\User;
use App\Services\RecommendationService;

/** F5: similar items on each listing, and a For You page from the student's viewing history. */
beforeEach(function () {
    $this->books = Category::factory()->create(['name' => 'Textbooks', 'slug' => 'textbooks']);
    $this->furniture = Category::factory()->create(['name' => 'Furniture', 'slug' => 'furniture']);
    $this->student = User::factory()->create();
    $this->seller = User::factory()->create();
});

function forSale(User $seller, Category $category, int $price, array $attributes = []): Listing
{
    $listing = Listing::factory()->create(['user_id' => $seller->id, 'category_id' => $category->id, 'price' => $price, ...$attributes]);
    ListingImage::factory()->create(['listing_id' => $listing->id, 'position' => 0]);

    return $listing;
}

// ---- Viewing history -----------------------------------------------------

it('remembers which listings a student opens, but not the seller or guests', function () {
    $listing = forSale($this->seller, $this->books, 1000);

    $this->actingAs($this->student)->get(route('listings.show', $listing))->assertOk();
    $this->actingAs($this->student)->get(route('listings.show', $listing))->assertOk();
    $this->actingAs($this->seller)->get(route('listings.show', $listing))->assertOk();
    auth()->logout();
    $this->get(route('listings.show', $listing))->assertOk();

    $view = ListingView::sole();
    expect($view->user_id)->toBe($this->student->id)
        ->and($view->view_count)->toBe(2);
});

// ---- Similar items -------------------------------------------------------

it('shows similar items: same category and type, within 30% of the price, closest first', function () {
    $listing = forSale($this->seller, $this->books, 1000);
    $close = forSale($this->seller, $this->books, 1100, ['title' => 'Close in price']);
    $edge = forSale($this->seller, $this->books, 700, ['title' => 'Edge of the band']);
    forSale($this->seller, $this->books, 1400, ['title' => 'Too dear']);
    forSale($this->seller, $this->books, 650, ['title' => 'Too cheap']);
    forSale($this->seller, $this->furniture, 1000, ['title' => 'Other category']);
    forSale($this->seller, $this->books, 1000, ['title' => 'Already sold', 'status' => 'sold']);
    forSale($this->student, $this->books, 1000, ['title' => 'My own book']);
    Listing::factory()->forRent()->create(['category_id' => $this->books->id, 'daily_rate' => 1000, 'title' => 'A rental']);

    $similar = app(RecommendationService::class)->similarTo($listing, $this->student);
    expect($similar->pluck('id')->all())->toBe([$close->id, $edge->id]);

    $this->actingAs($this->student)->get(route('listings.show', $listing))
        ->assertSee('Similar items')->assertSee('Close in price')->assertDontSee('My own book');
});

it('leaves the similar section out when there is nothing similar', function () {
    $listing = forSale($this->seller, $this->books, 1000);

    $this->get(route('listings.show', $listing))->assertDontSee('Similar items');
});

// ---- For You -------------------------------------------------------------

it('suggests listings like the ones I looked at, never my own or ones I have seen', function () {
    $seen = forSale($this->seller, $this->books, 1000);
    ListingView::factory()->create(['user_id' => $this->student->id, 'listing_id' => $seen->id, 'view_count' => 3]);
    forSale($this->seller, $this->books, 1200, ['title' => 'Linear algebra notes']);
    forSale($this->seller, $this->books, 5000, ['title' => 'Rare first edition']);
    forSale($this->seller, $this->furniture, 1000, ['title' => 'Study chair']);
    forSale($this->student, $this->books, 1000, ['title' => 'My own book']);

    $this->actingAs($this->student)->get(route('recommendations'))
        ->assertOk()
        ->assertSee('Linear algebra notes')
        ->assertDontSee('Rare first edition')
        ->assertDontSee('Study chair')
        ->assertDontSee('My own book')
        ->assertDontSee($seen->title);
});

it('puts the category I looked at most first', function () {
    $book = forSale($this->seller, $this->books, 1000);
    $chair = forSale($this->seller, $this->furniture, 1000);
    ListingView::factory()->create(['user_id' => $this->student->id, 'listing_id' => $book->id, 'view_count' => 1]);
    ListingView::factory()->create(['user_id' => $this->student->id, 'listing_id' => $chair->id, 'view_count' => 5]);
    $newChair = forSale($this->seller, $this->furniture, 1000);
    $newBook = forSale($this->seller, $this->books, 1000);

    expect(app(RecommendationService::class)->forYou($this->student)->pluck('id')->all())->toBe([$newChair->id, $newBook->id]);
});

it('asks a student with no history to look around first, and keeps guests out', function () {
    $this->actingAs($this->student)->get(route('recommendations'))->assertOk()->assertSee('Open a few listings');
    $this->actingAs($this->student)->get(route('home'))->assertSee(route('recommendations'), false);

    auth()->logout();
    $this->get(route('recommendations'))->assertRedirect(route('login'));
});
