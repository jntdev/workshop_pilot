<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandeArticleCout>
 */
class CommandeArticleCoutFactory extends Factory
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
            'commande_article_id' => fake()->unique()->numberBetween(1, 100000),
            'quantite' => 1,
            'prix_achat_ht' => fake()->randomFloat(2, 200, 3000),
            'frais_livraison_ht' => fake()->optional()->randomFloat(2, 10, 80),
        ];
    }
}
