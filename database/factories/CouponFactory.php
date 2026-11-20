<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    /** Default: an active 10 % coupon. */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->bothify('????##')),
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 500,
            'min_order_amount' => 500,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 100,
            'used_count' => 0,
            'is_active' => true,
        ];
    }

    public function fixed(int $amount = 200): static
    {
        return $this->state(fn () => [
            'discount_type' => 'fixed',
            'discount_value' => $amount,
            'max_discount' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subMonths(2), 'ends_at' => now()->subMonth()]);
    }

    public function usedUp(): static
    {
        return $this->state(fn () => ['usage_limit' => 5, 'used_count' => 5]);
    }
}
