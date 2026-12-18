<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientWithUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'surname' => 'required|string|max:255|unique:clients,surname',
            'prenom' => 'required|string|max:255',
            'adresse' => 'nullable|string|max:255',

            'telephone' => [
                'required',
                'string',
                'regex:/^(70|75|76|77|78|79)[0-9]{7}$/',
                'unique:clients,telephone',
            ],

            
            'user' => 'required|array',
            'user.login' => 'required|string|max:255|unique:users,login',
            'user.password' => [
                'required',
                'string',
                'min:5',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).+$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'surname.required' => 'Le nom du client est obligatoire.',
            'surname.unique' => 'Ce nom existe déjà.',
            'prenom.required' => 'Le prénom du client est obligatoire.',
            'telephone.required' => 'Le téléphone est obligatoire.',
            'telephone.regex' => 'Le numéro de téléphone est invalide.',
            'telephone.unique' => 'Ce numéro existe déjà.',
            'user.required' => 'Les informations du compte sont obligatoires.',
            'user.login.required' => 'Le login est obligatoire.',
            'user.login.unique' => 'Ce login existe déjà.',
            'user.password.required' => 'Le mot de passe est obligatoire.',
            'user.password.min' => 'Le mot de passe doit contenir au moins 5 caractères.',
            'user.password.regex' => 'Le mot de passe doit contenir une majuscule, une minuscule, un chiffre et un caractère spécial.',
        ];
    }
}
