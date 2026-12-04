<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGiftCardRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'min:1', 'max:10000'],
            'payment_method' => ['required', 'in:cb,liquide,cheque,virement,autre,don'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'buyer_name' => ['nullable', 'string', 'max:255'],
            'beneficiary_name' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Le montant de la carte est obligatoire.',
            'amount.numeric' => 'Le montant doit être un nombre.',
            'amount.min' => 'Le montant doit être d\'au moins 1 €.',
            'amount.max' => 'Le montant ne peut pas dépasser 10 000 €.',
            'payment_method.required' => 'Le moyen de paiement est obligatoire.',
            'payment_method.in' => 'Le moyen de paiement doit être : CB, Espèces, Chèque, Virement, Autre ou Don.',
            'client_id.exists' => 'Ce client n\'existe pas.',
            'expires_at.after' => 'La date de fin de validité doit être dans le futur.',
        ];
    }
}
