<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDetteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Informations de la dette
            'montant' => ['required', 'numeric', 'gt:0'],

            // Vérifier que le client existe
            'clientId' => ['required', 'integer', 'exists:clients,id'],

            // Vérifier les articles
            'articles' => ['required', 'array', 'min:1'],

            'articles.*.articleId' => [
                'required',
                'integer',
                'exists:articles,id',
            ],

            'articles.*.qteVente' => [
                'required',
                'integer',
                'gt:0',
            ],

            'articles.*.prixVente' => [
                'required',
                'numeric',
                'gt:0',
            ],

            // Paiement facultatif
            'paiement' => ['sometimes', 'array'],

            'paiement.montant' => [
                'required_with:paiement',
                'numeric',
                'gt:0',
                'lte:montant',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'montant.required' => 'Le montant de la dette est obligatoire.',
            'montant.numeric' => 'Le montant doit être un nombre.',
            'montant.gt' => 'Le montant doit être supérieur à zéro.',

            'clientId.required' => 'Le client est obligatoire.',
            'clientId.exists' => 'Le client sélectionné n’existe pas.',

            'articles.required' => 'Les articles sont obligatoires.',
            'articles.min' => 'La dette doit contenir au moins un article.',

            'articles.*.articleId.required' => 'L’identifiant de l’article est obligatoire.',
            'articles.*.articleId.exists' => 'Cet article sélectionné n’existe pas.',

            'articles.*.qteVente.required' => 'La quantité vendue est obligatoire.',
            'articles.*.qteVente.gt' => 'La quantité vendue doit être supérieure à zéro.',

            'articles.*.prixVente.required' => 'Le prix de vente est obligatoire.',
            'articles.*.prixVente.gt' => 'Le prix de vente doit être supérieur à zéro.',

            'paiement.montant.required_with' => 'Le montant du paiement est obligatoire.',
            'paiement.montant.lte' => 'Le paiement ne peut pas dépasser le montant de la dette.',
        ];
    }
}