<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    /** Default: the buyer of a completed order reviews its seller. */
    public function definition(): array
    {
        return [
            'reviewable_type' => 'order',
            'reviewable_id' => Order::factory()->completed(),
            'reviewer_id' => fn (array $a) => Order::find($a['reviewable_id'])->buyer_id,
            'seller_id' => fn (array $a) => Order::find($a['reviewable_id'])->seller_id,
            'rating' => fake()->numberBetween(3, 5),
            'comment' => fake()->sentence(),
        ];
    }
}
