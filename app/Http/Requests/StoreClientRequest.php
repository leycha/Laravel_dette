<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'surname' => 'required|string|max:255|unique:clients,surname',
            'adresse' => 'nullable|string|max:255',
            'telephone' => [
                'required',
                'string',
                'regex:/^(70|75|76|77|78|79)[0-9]{7}$/',
                'unique:clients,telephone',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'surname.required' => 'Le nom du client est obligatoire.',
            'surname.unique' => 'Ce nom existe déjà.',
            'telephone.required' => 'Le téléphone est obligatoire.',
            'telephone.regex' => 'Le numéro de téléphone est invalide.',
            'telephone.unique' => 'Ce numéro existe déjà.',
        ];
    }
}
