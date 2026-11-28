<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ListingQuestion> */
class ListingQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'asker_id' => User::factory(),
            'body' => fake()->sentence().'?',
            'answer' => null,
            'answered_at' => null,
        ];
    }

    public function answered(): static
    {
        return $this->state(fn () => ['answer' => fake()->sentence(), 'answered_at' => now()]);
    }
}
