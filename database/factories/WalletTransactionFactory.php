<?php

namespace Database\Factories;

use App\Modules\User\Models\User;
use App\Modules\Payment\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

class WalletTransactionFactory extends Factory
{
    protected $model = WalletTransaction::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'order_id'    => 'TXN-' . fake()->unique()->randomNumber(8),
            'type'        => fake()->randomElement(['topup', 'withdraw']),
            'amount'      => fake()->numberBetween(10000, 500000),
            'status'      => fake()->randomElement(['pending', 'success', 'failed']),
            'description' => fake()->sentence(),
        ];
    }
}
