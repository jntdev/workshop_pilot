<?php

namespace App\Http\Requests\Concerns;

use App\Enums\NatureArticle;
use Illuminate\Validation\Rule;

/**
 * Réception des articles d'une commande web (clé `reception`) : nature de chaque ligne et numéros de chaque
 * exemplaire (série du vélo, série de la batterie, marquage). La complétude est contrôlée par ReceptionCommande.
 */
trait ValidatesReception
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function reglesReception(bool $obligatoire): array
    {
        return [
            'reception' => [$obligatoire ? 'required' : 'nullable', 'array'],
            'reception.*.id' => ['required', 'integer', 'distinct'],
            'reception.*.nature' => ['required', Rule::enum(NatureArticle::class)],
            'reception.*.unites' => ['nullable', 'array', 'max:10'],
            'reception.*.unites.*.velo' => ['nullable', 'string', 'max:60'],
            'reception.*.unites.*.batterie' => ['nullable', 'string', 'max:60'],
            'reception.*.unites.*.marquage' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messagesReception(): array
    {
        return [
            'reception.required' => 'Renseignez la réception des articles.',
            'reception.*.id.required' => 'Chaque ligne doit indiquer son article.',
            'reception.*.id.distinct' => 'Un article apparaît deux fois.',
            'reception.*.nature.required' => 'Choisissez la nature de l\'article : VAE, vélo ou accessoire.',
            'reception.*.nature.enum' => 'La nature doit être : VAE, vélo ou accessoire.',
            'reception.*.unites.max' => 'Pas plus de 10 exemplaires par ligne.',
            'reception.*.unites.*.velo.max' => 'Le n° de série du vélo ne doit pas dépasser 60 caractères.',
            'reception.*.unites.*.batterie.max' => 'Le n° de série de la batterie ne doit pas dépasser 60 caractères.',
            'reception.*.unites.*.marquage.max' => 'Le n° de marquage ne doit pas dépasser 60 caractères.',
        ];
    }
}
