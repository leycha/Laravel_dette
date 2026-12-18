<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Autoriser la requête.
     * Les autorisations seront contrôlées par les middlewares.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation.
     */
    public function rules(): array
    {
        return [
            'clientId' => [
                'required',
                'integer',
                'exists:clients,id',
            ],

            'prenom' => [
                'required',
                'string',
                'max:255',
            ],

            'login' => [
                'required',
                'string',
                'max:255',
                'unique:users,login',
            ],

            'password' => [
                'required',
                'string',
                'min:5',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).+$/',
            ],

            'photo' => [
                
                'image',
                'mimes:jpg,jpeg,png,webp',
                
            ],
        ];
    }

    /**
     * Messages personnalisés.
     */
    public function messages(): array
    {
        return [
            'clientId.required' => 'L identifiant du client est obligatoire.',
            'clientId.exists' => 'Ce client n existe pas.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'login.required' => 'Le login est obligatoire.',
            'login.unique' => 'Ce login est déjà utilisé.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 5 caractères.',
            'password.regex' => 'Le mot de passe doit contenir une majuscule, une minuscule, un chiffre et un caractère spécial.',
            'photo.image' => 'Le fichier doit être une image.',
            'photo.mimes' => 'La photo doit être au format JPG, JPEG, PNG ou WEBP.',
           
        ];
    }
}
