<?php

namespace App\Http\Requests\Ai;

/**
 * Envoi par mail d'une liste de cartes cadeaux en PDF : destinataire, objet et message facultatifs,
 * aperçu sans envoi (dry_run).
 */
class SendAiGiftCardsRequest extends GiftCardsPdfRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'to' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:5000'],
            'dry_run' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'to.required' => 'Indiquez l\'adresse e-mail du destinataire (to).',
            'to.email' => 'L\'adresse e-mail du destinataire n\'est pas valide.',
        ];
    }
}
