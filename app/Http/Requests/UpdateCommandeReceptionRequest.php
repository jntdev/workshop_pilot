<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesReception;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCommandeReceptionRequest extends FormRequest
{
    use ValidatesReception;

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
        return $this->reglesReception(obligatoire: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->messagesReception();
    }

    /**
     * @return list<array{id: int, nature: string, unites?: list<array{velo?: string|null, batterie?: string|null, marquage?: string|null}>|null}>
     */
    public function lignes(): array
    {
        return $this->validated('reception');
    }
}
