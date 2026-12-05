<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandeSuivi>
 */
class CommandeSuiviFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'commande_id' => fake()->unique()->numberBetween(1, 100000),
            'client_id' => null,
            'delai_semaines' => fake()->optional()->numberBetween(0, 8),
            'note_interne' => fake()->optional()->sentence(),
        ];
    }
}
