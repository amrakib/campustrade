<?php

use App\Models\Listing;

/* The board's price slider runs from 0 to the highest price on sale, rounded up. */

it('ends the slider at the highest active price, rounded up to the next 500', function () {
    Listing::factory()->create(['price' => 1800]);
    Listing::factory()->forRent()->create(['daily_rate' => 2350]);
    Listing::factory()->sold()->create(['price' => 90000]);

    expect(Listing::priceCeiling())->toBe(2500);

    $this->get('/')->assertOk()->assertSee('priceRange(2500', false);
});

it('still gives the slider a range when nothing is on sale', function () {
    expect(Listing::priceCeiling())->toBe(1000);
});

it('counts the filters that are on for the phone badge, price once', function (array $query, int $count) {
    $this->get(route('home', $query))->assertOk()->assertViewHas('activeFilters', $count);
})->with([
    'none' => [[], 0],
    'price range counts once' => [['min_price' => 100, 'max_price' => 900], 1],
    'price, condition and sort' => [['min_price' => 100, 'condition' => 'good', 'sort' => 'price_asc'], 3],
]);

it('gives the board ready-made condition and sort options', function () {
    $this->get('/')->assertOk()
        ->assertViewHas('conditionOptions', fn (array $o) => $o[0] === ['value' => '', 'label' => 'Any'] && count($o) === 6)
        ->assertViewHas('sortOptions', fn (array $o) => $o[0] === ['value' => 'newest', 'label' => 'Newest']);
});
