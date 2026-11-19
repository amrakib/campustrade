<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ListingView;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ListingView> */
class ListingViewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'listing_id' => Listing::factory(),
            'view_count' => fake()->numberBetween(1, 5),
            'last_viewed_at' => fake()->dateTimeBetween('-10 days'),
        ];
    }
}
