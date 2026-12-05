<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListDemandesRecontactRequest extends FormRequest
{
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
        return [
            'filtre' => ['nullable', 'in:non_traitees,toutes'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filtre.in' => 'Le filtre doit être « non_traitees » ou « toutes ».',
            'page.integer' => 'Le numéro de page doit être un entier.',
            'page.min' => 'Le numéro de page doit être supérieur à 0.',
        ];
    }

    public function seulementNonTraitees(): bool
    {
        return $this->input('filtre', 'non_traitees') === 'non_traitees';
    }
}
