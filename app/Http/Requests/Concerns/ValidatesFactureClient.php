<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/**
 * Informations du client saisies à l'émission d'une facture de commande web (clé `facture`).
 * Adresse obligatoire, sauf opposition d'un particulier ; raison sociale obligatoire pour un professionnel.
 */
trait ValidatesFactureClient
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function reglesFacture(bool $obligatoire): array
    {
        $estProfessionnel = fn (): bool => $this->boolean('facture.professionnel');

        return [
            'facture' => [$obligatoire ? 'required' : 'nullable', 'array'],
            'facture.nom' => ['required_with:facture', 'string', 'max:190'],
            'facture.professionnel' => ['boolean'],
            'facture.adresse' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->filled('facture') && ($estProfessionnel() || ! $this->boolean('facture.adresse_masquee'))),
            ],
            'facture.adresse_masquee' => ['boolean'],
            'facture.raison_sociale' => ['nullable', 'string', 'max:190', Rule::requiredIf($estProfessionnel)],
            'facture.siren' => ['nullable', 'string', 'regex:/^\d{3}\s?\d{3}\s?\d{3}$/'],
            'facture.tva' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}[0-9A-Za-z ]{2,16}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messagesFacture(): array
    {
        return [
            'facture.required' => 'Renseignez les informations de facturation du client.',
            'facture.nom.required_with' => 'Le nom du client à facturer est obligatoire.',
            'facture.nom.max' => 'Le nom du client ne doit pas dépasser 190 caractères.',
            'facture.adresse.required' => 'L\'adresse du client est obligatoire sur la facture, sauf si un particulier s\'y oppose.',
            'facture.adresse.max' => 'L\'adresse ne doit pas dépasser 500 caractères.',
            'facture.raison_sociale.required' => 'La raison sociale est obligatoire pour un client professionnel.',
            'facture.siren.regex' => 'Le SIREN doit compter 9 chiffres.',
            'facture.tva.regex' => 'Le numéro de TVA intracommunautaire n\'est pas valide (ex. : FR12 345678901).',
        ];
    }
}
