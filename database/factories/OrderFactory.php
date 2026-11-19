<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    /** Default: a paid, placed order. */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2, 100) * 100;

        return [
            'number' => 'CT-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
            'payment_id' => Payment::factory()->paid(),
            'buyer_id' => User::factory(),
            'seller_id' => User::factory(),
            'status' => 'placed',
            'subtotal' => $subtotal,
            'commission_amount' => round($subtotal * config('campustrade.commission_rate'), 2),
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(fn () => ['status' => 'pending_payment', 'payment_id' => Payment::factory()]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => 'confirmed']);
    }

    public function handedOver(): static
    {
        return $this->state(fn () => ['status' => 'handed_over', 'handed_over_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'handed_over_at' => now()->subDay(),
            'completed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
