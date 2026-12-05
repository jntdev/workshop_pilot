<?php

namespace App\Http\Requests;

use App\Enums\CommandeStatut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCommandesRequest extends FormRequest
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
            'statut' => ['nullable', Rule::enum(CommandeStatut::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'statut.enum' => 'Ce statut de commande n\'existe pas.',
            'q.max' => 'La recherche ne doit pas dépasser 100 caractères.',
            'page.integer' => 'Le numéro de page doit être un entier.',
            'page.min' => 'Le numéro de page doit être supérieur à 0.',
        ];
    }

    public function statut(): ?CommandeStatut
    {
        return $this->enum('statut', CommandeStatut::class);
    }
}
