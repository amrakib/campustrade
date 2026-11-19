<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ServiceSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceSlot> */
class ServiceSlotFactory extends Factory
{
    public function definition(): array
    {
        $hour = fake()->numberBetween(9, 19);

        return [
            'listing_id' => Listing::factory()->service(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'start_time' => sprintf('%02d:00', $hour),
            'end_time' => sprintf('%02d:00', $hour + 1),
            'is_active' => true,
        ];
    }
}
