<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Listing> */
class ListingFactory extends Factory
{
    /** Default: an active item for sale. */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'type' => 'sale',
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->paragraph(),
            'condition' => fake()->randomElement(['new', 'like_new', 'good', 'fair', 'poor']),
            'price' => fake()->numberBetween(2, 400) * 50,
            'daily_rate' => null,
            'deposit_amount' => null,
            'status' => 'active',
            'pickup_location' => fake()->randomElement(['Main gate', 'Library', 'Cafeteria', 'Hall A', 'CSE building']),
            'expires_at' => now()->addDays(config('campustrade.listing_lifetime_days')),
        ];
    }

    public function forRent(): static
    {
        return $this->state(fn () => [
            'type' => 'rent',
            'price' => null,
            'daily_rate' => fake()->numberBetween(2, 30) * 10,
            'deposit_amount' => fake()->numberBetween(5, 40) * 100,
        ]);
    }

    public function service(): static
    {
        return $this->state(fn () => [
            'type' => 'service',
            'condition' => null,
            'price' => fake()->numberBetween(3, 20) * 50,
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn () => [
            'status' => 'reserved',
            'reserved_until' => now()->addMinutes(config('campustrade.checkout_hold_minutes')),
        ]);
    }

    public function sold(): static
    {
        return $this->state(fn () => ['status' => 'sold']);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['status' => 'expired', 'expires_at' => now()->subDay()]);
    }
}
