<?php

namespace Database\Factories;

use App\Enums\CommandeStatut;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommandeChangementStatut>
 */
class CommandeChangementStatutFactory extends Factory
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
            'ancien_statut' => CommandeStatut::Nouvelle,
            'nouveau_statut' => CommandeStatut::Confirmee,
            'user_id' => null,
            'email_client_envoye_le' => now(),
        ];
    }
}
