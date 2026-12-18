<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            '*' => ['required', 'array'],
            '*.id' => ['required', 'integer'],
            '*.qteStock' => [
             'required',
             'numeric',
              function ($attribute, $value, $fail) {
               if ($value <= 0) {
               $fail('La quantité en stock doit être positive.');
        }
    },
],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (count($this->all()) === 0) {
                    $validator->errors()->add(
                        'articles',
                        'Le tableau doit contenir au moins un article.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            '*.id.required' => 'L’identifiant de l’article est obligatoire.',
            '*.id.integer' => 'L’identifiant doit être un nombre entier.',
            '*.qteStock.required' => 'La quantité en stock est obligatoire.',
            '*.qteStock.numeric' => 'La quantité en stock doit être numérique.',
            '*.qteStock.gt' => 'La quantité en stock doit être positive.',
        ];
    }
}