<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCommandeCoutsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Une entrée par ligne de la commande : prix d'achat HT unitaire et frais de livraison HT de la ligne,
     * vides tant qu'ils ne sont pas connus.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'articles' => ['required', 'array', 'min:1'],
            'articles.*.id' => ['required', 'integer', 'distinct'],
            'articles.*.prix_achat_ht' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'articles.*.frais_livraison_ht' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'articles.required' => 'Indiquez les coûts d\'au moins un article.',
            'articles.*.id.required' => 'Chaque ligne doit indiquer son article.',
            'articles.*.id.distinct' => 'Un article apparaît deux fois.',
            'articles.*.prix_achat_ht.numeric' => 'Le prix d\'achat doit être un nombre.',
            'articles.*.prix_achat_ht.min' => 'Le prix d\'achat ne peut pas être négatif.',
            'articles.*.prix_achat_ht.max' => 'Le prix d\'achat est trop élevé.',
            'articles.*.frais_livraison_ht.numeric' => 'Les frais de livraison doivent être un nombre.',
            'articles.*.frais_livraison_ht.min' => 'Les frais de livraison ne peuvent pas être négatifs.',
            'articles.*.frais_livraison_ht.max' => 'Les frais de livraison sont trop élevés.',
        ];
    }

    /**
     * @return list<array{id: int, prix_achat_ht: float|null, frais_livraison_ht: float|null}>
     */
    public function lignes(): array
    {
        return array_map(fn (array $ligne) => [
            'id' => (int) $ligne['id'],
            'prix_achat_ht' => isset($ligne['prix_achat_ht']) ? (float) $ligne['prix_achat_ht'] : null,
            'frais_livraison_ht' => isset($ligne['frais_livraison_ht']) ? (float) $ligne['frais_livraison_ht'] : null,
        ], $this->validated('articles'));
    }
}
