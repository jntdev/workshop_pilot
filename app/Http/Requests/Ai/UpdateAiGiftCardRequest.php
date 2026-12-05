<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Correction d'une carte cadeau par l'API AI : acheteur (ou donateur), bénéficiaire, validité, note.
 * Le montant et le moyen de paiement ne se modifient pas.
 */
class UpdateAiGiftCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'buyer_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'beneficiary_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'expires_at' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after:today'],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'amount' => ['prohibited'],
            'initial_amount' => ['prohibited'],
            'payment_method' => ['prohibited'],
            'dry_run' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expires_at.date_format' => 'La date de fin de validité doit être au format AAAA-MM-JJ.',
            'expires_at.after' => 'La date de fin de validité doit être dans le futur.',
            'amount.prohibited' => 'Le montant d\'une carte ne se modifie pas : annulez-la et créez-en une autre.',
            'initial_amount.prohibited' => 'Le montant d\'une carte ne se modifie pas : annulez-la et créez-en une autre.',
            'payment_method.prohibited' => 'Le moyen de paiement d\'une carte ne se modifie pas.',
        ];
    }
}
