<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use App\Models\WantedRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WantedRequest> */
class WantedRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'keywords' => fake()->words(2, true),
            'max_price' => fake()->numberBetween(5, 100) * 100,
            'status' => 'open',
            'expires_at' => now()->addDays(config('campustrade.wanted_request_lifetime_days')),
        ];
    }
}
