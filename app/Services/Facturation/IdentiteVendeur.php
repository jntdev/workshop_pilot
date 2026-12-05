<?php

namespace App\Services\Facturation;

/**
 * Identité légale du vendeur, recopiée telle quelle dans les documents émis (factures, bons de livraison) pour que
 * leur PDF ne dépende plus de la configuration après l'émission.
 */
class IdentiteVendeur
{
    /**
     * @return array<string, string|null>
     */
    public function instantane(): array
    {
        return [
            'nom_commercial' => config('company.name'),
            'denomination' => config('company.legal_name'),
            'forme_juridique' => config('company.legal_form'),
            'capital' => config('company.capital'),
            'adresse' => config('company.address'),
            'code_postal' => config('company.postal_code'),
            'ville' => config('company.city'),
            'pays' => config('company.country'),
            'siren' => config('company.siren'),
            'siret' => config('company.siret'),
            'rcs' => config('company.rcs'),
            'tva' => config('company.tva_number'),
            'telephone' => config('company.phone'),
            'email' => config('company.email'),
        ];
    }

    public function adresseMagasin(): string
    {
        return config('company.address').', '.config('company.postal_code').' '.config('company.city');
    }
}
