<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandeFacture>
 */
class CommandeFactureFactory extends Factory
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
            'numero' => now()->format('Ymd').'-'.fake()->unique()->numberBetween(1, 999),
            'emise_le' => now(),
            'total_ht' => 1000,
            'total_tva' => 200,
            'total_ttc' => 1200,
            'instantane' => [
                'vendeur' => [],
                'client' => ['nom' => fake()->name(), 'adresse' => null, 'adresse_masquee' => true, 'professionnel' => false, 'raison_sociale' => null, 'siren' => null, 'tva' => null, 'email' => null, 'telephone' => null],
                'commande' => ['numero' => null, 'date' => null],
                'lignes' => [],
                'tva' => [],
                'paiements' => [],
                'total_regle' => 1200,
                'mentions' => [],
            ],
        ];
    }
}
