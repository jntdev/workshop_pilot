<?php

namespace App\Http\Requests\Ai;

use App\Http\Requests\StoreGiftCardRequest;

/**
 * Création de cartes cadeaux par l'API AI : les mêmes champs que depuis la page, plus le nombre de cartes identiques
 * à créer (une liste pour une association, par exemple) et l'aperçu sans enregistrement (dry_run).
 */
class StoreAiGiftCardsRequest extends StoreGiftCardRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'dry_run' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'count.min' => 'Il faut créer au moins une carte.',
            'count.max' => 'Pas plus de 50 cartes à la fois.',
        ];
    }
}
