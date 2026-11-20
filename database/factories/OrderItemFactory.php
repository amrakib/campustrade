<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderItem> */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'listing_id' => fn (array $attributes) => Listing::factory()->sold()->create([
                'user_id' => Order::find($attributes['order_id'])->seller_id,
            ])->id,
            'title' => fn (array $attributes) => Listing::find($attributes['listing_id'])->title,
            'price' => fn (array $attributes) => Listing::find($attributes['listing_id'])->price,
        ];
    }
}
