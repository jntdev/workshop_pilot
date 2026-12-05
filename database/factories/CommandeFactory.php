<?php

namespace Database\Factories;

use App\Enums\CommandeStatut;
use App\Models\Commande;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Commande>
 */
class CommandeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'numero' => null,
            'user_id' => null,
            'nom' => fake()->firstName().' '.fake()->lastName(),
            'email' => mb_strtolower(fake()->unique()->safeEmail()),
            'telephone' => '06'.fake()->numerify('########'),
            'message' => fake()->optional()->sentence(),
            'total' => fake()->numberBetween(300, 6000),
            'total_confirme' => null,
            'statut' => CommandeStatut::Nouvelle,
            'locale' => 'fr',
            'email_envoye_le' => now(),
        ];
    }

    /**
     * Le site attribue le numéro dans la même transaction que la création, à partir de l'id.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Commande $commande) {
            if ($commande->numero === null) {
                $commande->forceFill(['numero' => 'CMD-'.str_pad((string) $commande->id, 5, '0', STR_PAD_LEFT)])->save();
            }
        });
    }

    public function statut(CommandeStatut $statut): static
    {
        return $this->state(fn () => ['statut' => $statut]);
    }

    public function emailVenteNonParti(): static
    {
        return $this->state(fn () => ['email_envoye_le' => null]);
    }
}
