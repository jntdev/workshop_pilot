<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DemandeRecontactTraitement>
 */
class DemandeRecontactTraitementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'demande_recontact_id' => fake()->unique()->numberBetween(1, 100000),
            'user_id' => null,
            'traitee_le' => now(),
        ];
    }
}
