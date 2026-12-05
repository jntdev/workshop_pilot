<?php

namespace Database\Factories;

use App\Models\GiftCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GiftCard>
 */
class GiftCardFactory extends Factory
{
    protected $model = GiftCard::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = $this->faker->randomElement([30, 50, 80, 100, 150]);

        return [
            'code' => GiftCard::generateCode(),
            'initial_amount' => $amount,
            'balance' => $amount,
            'buyer_name' => $this->faker->name(),
            'beneficiary_name' => $this->faker->optional()->name(),
            'payment_method' => $this->faker->randomElement(['cb', 'liquide', 'cheque']),
            'issued_at' => now(),
            'expires_at' => now()->addYear()->toDateString(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()->toDateString()]);
    }
}
