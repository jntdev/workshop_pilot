<?php

namespace App\Http\Requests\Ai;

use App\Services\GiftCards\GiftCardPdf;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Liste de cartes cadeaux à mettre dans un PDF (téléchargement, ou envoi par mail avec SendAiGiftCardsRequest).
 * `ids` accepte un tableau ou une liste séparée par des virgules (« 3,4,5 »).
 */
class GiftCardsPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('ids'))) {
            $this->merge(['ids' => array_values(array_filter(array_map('trim', explode(',', $this->input('ids'))), 'strlen'))]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
            'format' => ['nullable', 'in:'.implode(',', GiftCardPdf::FORMATS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Indiquez les cartes à mettre dans le PDF (ids).',
            'ids.max' => 'Pas plus de 100 cartes dans un PDF.',
            'ids.*.integer' => 'Chaque carte se désigne par son id (nombre entier).',
            'ids.*.distinct' => 'Une même carte est demandée deux fois.',
            'format.in' => 'Le format doit être a5 (une carte par page) ou a6 (4 cartes par feuille A4).',
        ];
    }

    public function pdfFormat(): string
    {
        return $this->validated('format') ?? 'a5';
    }
}
