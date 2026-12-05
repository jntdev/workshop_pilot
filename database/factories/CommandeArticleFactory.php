<?php

namespace Database\Factories;

use App\Models\Commande;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandeArticle>
 */
class CommandeArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->randomElement(['adonis-3', 'linaria-ng', 'mmr-kenta', 'cronos-3']);
        $couleur = fake()->randomElement(['Bleu gris', 'Noir', 'Vert']);

        return [
            'commande_id' => Commande::factory(),
            'immat' => 'VDA-'.strtoupper(fake()->bothify('??##??')),
            'configuration' => "{$slug}|v:500wh|c:{$couleur}|t:M",
            'slug' => $slug,
            'velo' => 'Neomouv '.strtoupper($slug),
            'details' => ['Version : 500 Wh', "Couleur : {$couleur}", 'Taille : M'],
            'resume' => ['500 Wh', $couleur, 'Taille M'],
            'options' => [],
            'prix' => fake()->numberBetween(300, 4000),
            'quantite' => 1,
            'image' => "images/catalogue/neomouv/{$slug}_thumb.webp",
            'lien' => "https://lesvelosdarmor.bzh/fr/vente/neomouv/{$slug}",
        ];
    }

    /**
     * Vélo configurable Adris : options numérotées, prix calculé par la page du site.
     */
    public function configurableAdris(): static
    {
        return $this->state(fn () => [
            'configuration' => 'adris-rouleur-axp2|v:15679169593669|1:ml7v7ui3-59i,4:mpuw9ok6-7pn,',
            'slug' => 'adris-rouleur-axp2',
            'velo' => 'Adris Rouleur AXP2',
            'details' => ['Version : 105 Di2', 'Roues : MAVIC KSYRIUM 30', 'Selle : Prologo'],
            'resume' => ['105 Di2', 'Blanc Lunaire', 'Taille M'],
            'options' => ['Roues : MAVIC KSYRIUM 30 (+200 €)'],
        ]);
    }
}
