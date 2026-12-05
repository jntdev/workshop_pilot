<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandePaiement>
 */
class CommandePaiementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'commande_id' => fake()->numberBetween(1, 100000),
            'amount' => fake()->randomFloat(2, 50, 2000),
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'paid_at' => now(),
            'note' => null,
            'user_id' => null,
        ];
    }
}
