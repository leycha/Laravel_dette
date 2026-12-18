<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Dette;

class StorePaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'montant' => [
                'required',
                'numeric',
                'gt:0',

                function ($attribute, $value, $fail) {

                    $dette = Dette::with('paiements')
                        ->find($this->route('id'));

                    if (!$dette) {
                        return;
                    }

                    // Calculer le montant déjà payé
                    $dejaPaye = $dette->paiements->sum('montant');

                    // Calculer le montant restant
                    $montantRestant = $dette->montant - $dejaPaye;

                    // Vérifier le montant envoyé
                    if ($value > $montantRestant) {
                        $fail("Le montant dépasse le montant restant de la dette : {$montantRestant}.");
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'montant.required' => 'Le montant est obligatoire.',
            'montant.numeric' => 'Le montant doit être numérique.',
            'montant.gt' => 'Le montant doit être strictement positif.',
        ];
    }
}