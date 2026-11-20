<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WalletTransaction> */
class WalletTransactionFactory extends Factory
{
    public function definition(): array
    {
        $amount = fake()->numberBetween(1, 50) * 100;

        return [
            'wallet_id' => Wallet::factory(),
            'type' => 'sale_credit',
            'amount' => $amount,
            'balance_after' => $amount,
            'description' => 'Sale credit',
        ];
    }
}
