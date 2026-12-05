<?php

namespace Database\Factories;

use App\Models\Panier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PanierArticle>
 */
class PanierArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $configuration = 'adonis-3|c:'.fake()->unique()->colorName();

        return [
            'panier_id' => Panier::factory(),
            'empreinte' => sha1($configuration),
            'immat' => 'VDA-'.strtoupper(fake()->bothify('??##??')),
            'configuration' => $configuration,
            'slug' => 'adonis-3',
            'velo' => 'Neomouv ADONIS 3',
            'details' => ['Couleur : Bleu gris'],
            'resume' => ['Bleu gris'],
            'options' => [],
            'prix' => fake()->numberBetween(300, 4000),
            'quantite' => 1,
            'image' => null,
            'lien' => 'https://lesvelosdarmor.bzh/fr/vente/neomouv/adonis-3',
        ];
    }
}
