<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Report> */
class ReportFactory extends Factory
{
    /** Default: an open report about a listing. */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reportable_type' => 'listing',
            'reportable_id' => Listing::factory(),
            'reason' => fake()->randomElement(['scam', 'prohibited', 'offensive', 'spam', 'other']),
            'details' => fake()->sentence(),
            'status' => 'open',
        ];
    }

    public function aboutUser(): static
    {
        return $this->state(fn () => ['reportable_type' => 'user', 'reportable_id' => User::factory()]);
    }
}
