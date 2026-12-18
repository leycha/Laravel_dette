<?php namespace App\Http\Requests; 
use Illuminate\Foundation\Http\FormRequest; 
use Illuminate\Contracts\Validation\Validator; 
use Illuminate\Http\Exceptions\HttpResponseException; 
use Illuminate\Validation\Rule;
 class StoreUserRequest extends FormRequest {    
    public function authorize(): bool    {       
         return true;   
          }   
          public function rules(): array    {       
             return [ 'nom' => 'required|string|max:255',            
             'prenom' => 'required|string|max:255',            
             'login' => 'required|string|max:100|unique:users,login',            
             'password' => 'required|string|min:8',           
              'role' => ['required', Rule::in(['Admin', 'Boutiquier', 'Client'])],           
               'active' => 'required|boolean',        ];    
               }   
                protected function failedValidation(Validator $validator)    {        
                    throw new HttpResponseException(           
                         response()->json([  'status' => 422,                
                         'data' => $validator->errors(),               
                          'message' => 'Erreur de validation'            ],
                           422)       
                            );   
                             } }