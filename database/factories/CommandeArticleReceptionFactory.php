<?php

namespace Database\Factories;

use App\Enums\NatureArticle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandeArticleReception>
 */
class CommandeArticleReceptionFactory extends Factory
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
            'nature' => NatureArticle::Vae,
            'unites' => [['velo' => strtoupper(fake()->bothify('WD####??')), 'batterie' => strtoupper(fake()->bothify('BT######')), 'marquage' => null]],
        ];
    }
}
