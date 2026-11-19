<?php

namespace Database\Factories;

use App\Models\PayoutRequest;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayoutRequest> */
class PayoutRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'amount' => fake()->numberBetween(1, 20) * 100,
            'status' => 'pending',
            'method' => 'bkash',
            'account_number' => '017'.fake()->numerify('########'),
        ];
    }
}
