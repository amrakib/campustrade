<?php

namespace Database\Factories;

use App\Models\Meetup;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Meetup> */
class MeetupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->confirmed(),
            'proposed_by' => fn (array $attributes) => Order::find($attributes['order_id'])->buyer_id,
            'location' => fake()->randomElement(['Main gate', 'Library ground floor', 'Cafeteria', 'CSE lobby']),
            'scheduled_at' => now()->addDays(2)->setTime(14, 0),
            'status' => 'proposed',
        ];
    }

    public function agreed(): static
    {
        return $this->state(fn () => ['status' => 'agreed', 'agreed_at' => now()]);
    }
}
