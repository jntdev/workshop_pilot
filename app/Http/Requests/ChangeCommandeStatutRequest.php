<?php

namespace App\Http\Requests;

use App\Enums\CommandeStatut;
use App\Http\Requests\Concerns\ValidatesFactureClient;
use App\Http\Requests\Concerns\ValidatesReception;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeCommandeStatutRequest extends FormRequest
{
    use ValidatesFactureClient, ValidatesReception;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prix, délai et fiche Client ne servent qu'au passage à « Confirmée ».
     * `client_id` : fiche existante choisie ; `client` : fiche à créer avec cette identité.
     * `facture` : informations de facturation, exigées au premier passage à un statut vendu (voir CommandeStatutUpdater).
     * `reception` : nature et numéros de série des articles, exigés complets pour « Prête à retirer » et « Retirée ».
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'statut' => ['required', Rule::enum(CommandeStatut::class)],
            'total_confirme' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'delai_semaines' => ['nullable', 'integer', 'min:0', 'max:52'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client' => ['nullable', 'array', 'prohibits:client_id'],
            'client.prenom' => ['required_with:client', 'string', 'max:255'],
            'client.nom' => ['required_with:client', 'string', 'max:255'],
            ...$this->reglesFacture(obligatoire: false),
            ...$this->reglesReception(obligatoire: false),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'statut.required' => 'Le statut est obligatoire.',
            'statut.enum' => 'Ce statut de commande n\'existe pas.',
            'total_confirme.integer' => 'Le prix confirmé doit être un nombre entier d\'euros.',
            'total_confirme.min' => 'Le prix confirmé ne peut pas être négatif.',
            'total_confirme.max' => 'Le prix confirmé est trop élevé.',
            'delai_semaines.integer' => 'Le délai doit être un nombre entier de semaines.',
            'delai_semaines.min' => 'Le délai ne peut pas être négatif.',
            'delai_semaines.max' => 'Le délai ne peut pas dépasser 52 semaines.',
            'client_id.exists' => 'Cette fiche client n\'existe pas.',
            'client.prohibits' => 'Choisissez une fiche client existante ou créez-en une, pas les deux.',
            'client.prenom.required_with' => 'Le prénom du client est obligatoire.',
            'client.nom.required_with' => 'Le nom du client est obligatoire.',
            ...$this->messagesFacture(),
            ...$this->messagesReception(),
        ];
    }

    public function statut(): CommandeStatut
    {
        return $this->enum('statut', CommandeStatut::class);
    }

    /**
     * @return array{total_confirme?: int|null, delai_semaines?: int|null, client_id?: int|null, client?: array{prenom: string, nom: string}|null, facture?: array<string, mixed>|null, reception?: list<array<string, mixed>>|null}
     */
    public function donnees(): array
    {
        return $this->safe()->only(['total_confirme', 'delai_semaines', 'client_id', 'client', 'facture', 'reception']);
    }
}
