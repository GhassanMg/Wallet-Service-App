<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Wallet>
 */
class WalletFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_name' => $this->faker->name(),
            'currency' => $this->faker->randomElement(['USD', 'EUR', 'GBP']),
            'balance' => $this->faker->numberBetween(0, 100000), // Random balance up to $1,000
        ];
    }
}
