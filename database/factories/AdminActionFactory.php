<?php

namespace Database\Factories;

use App\Models\AdminAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AdminAction> */
class AdminActionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'admin_id' => User::factory()->admin(),
            'action' => 'warn',
            'target_type' => 'user',
            'target_id' => User::factory(),
            'note' => fake()->sentence(),
        ];
    }
}
