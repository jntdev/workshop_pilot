<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesFactureClient;
use Illuminate\Foundation\Http\FormRequest;

class EmettreFactureCommandeRequest extends FormRequest
{
    use ValidatesFactureClient;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->reglesFacture(obligatoire: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->messagesFacture();
    }

    /**
     * @return array{nom: string, adresse?: string|null, adresse_masquee?: bool, professionnel?: bool, raison_sociale?: string|null, siren?: string|null, tva?: string|null}
     */
    public function client(): array
    {
        return $this->validated('facture');
    }
}
