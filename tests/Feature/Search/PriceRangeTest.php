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
