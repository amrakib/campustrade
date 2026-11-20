<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Offer> */
class OfferFactory extends Factory
{
    /** Default: a pending offer at 80 % of the listing price. */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'buyer_id' => User::factory(),
            'amount' => fn (array $attributes) => round(Listing::find($attributes['listing_id'])->price * 0.8, 2),
            'status' => 'pending',
            'expires_at' => now()->addHours(config('campustrade.offer_lifetime_hours')),
        ];
    }

    public function countered(): static
    {
        // Lazy closure: resolved after create() overrides, so listing_id is final.
        return $this->state(fn () => [
            'status' => 'countered',
            'counter_amount' => fn (array $a) => round(Listing::find($a['listing_id'])->price * 0.9, 2),
            'responded_at' => now(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => 'accepted', 'responded_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['status' => 'expired', 'expires_at' => now()->subHour()]);
    }
}
