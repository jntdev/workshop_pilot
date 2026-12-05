<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCommandeSuiviRequest extends FormRequest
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
            'note_interne' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'delai_semaines' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:52'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note_interne.max' => 'La note interne ne doit pas dépasser 5 000 caractères.',
            'delai_semaines.integer' => 'Le délai doit être un nombre entier de semaines.',
            'delai_semaines.min' => 'Le délai ne peut pas être négatif.',
            'delai_semaines.max' => 'Le délai ne peut pas dépasser 52 semaines.',
        ];
    }
}
