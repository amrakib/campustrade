<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    /** Default: an open checkout payment inside its hold window. */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2, 100) * 100;

        return [
            'user_id' => User::factory(),
            'purpose' => 'checkout',
            'tran_id' => 'CT'.Str::upper(Str::random(14)),
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'amount' => $subtotal,
            'status' => 'initiated',
            'expires_at' => now()->addMinutes(config('campustrade.checkout_hold_minutes')),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'paid',
            'val_id' => Str::upper(Str::random(16)),
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => 'failed']);
    }

    public function forRental(): static
    {
        return $this->state(fn () => ['purpose' => 'rental']);
    }
}
