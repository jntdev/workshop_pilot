<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DemandeRecontact>
 */
class DemandeRecontactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'immat' => 'VDA-'.strtoupper(fake()->bothify('??##??')),
            'configuration' => 'adonis-3|c:Bleu gris',
            'slug' => 'adonis-3',
            'objet' => 'question',
            'velo' => 'Neomouv ADONIS 3',
            'details' => ['Couleur : Bleu gris'],
            'prix' => '2 340 €',
            'lien' => 'https://lesvelosdarmor.bzh/fr/vente/neomouv/adonis-3',
            'email' => mb_strtolower(fake()->safeEmail()),
            'telephone' => null,
            'message' => fake()->sentence(),
            'locale' => 'fr',
            'email_envoye_le' => now(),
        ];
    }
}
