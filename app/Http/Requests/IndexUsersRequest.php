<?php 
    namespace App\Http\Requests; 
    use Illuminate\Foundation\Http\FormRequest; 
    use Illuminate\Contracts\Validation\Validator; 
    use Illuminate\Http\Exceptions\HttpResponseException; 
    use Illuminate\Validation\Rule; 
       class IndexUsersRequest extends FormRequest {    
          public function authorize(): bool    {        
            return true;    
             }    
             public function rules(): array    {
                        return [            
                            'role' => [  'nullable',               
                             Rule::in(['Admin', 'Boutiquier', 'Client'])           
                              ],           
                               'active' => [ 'nullable',               
                                Rule::in(['oui', 'non'])           
                                 ],       
                                  ];   
                                   }   
                                    protected function failedValidation(Validator $validator)    {
                                                throw new HttpResponseException(            
                                                    response()->json([ 'status' => 422,                
                                                    'data' => $validator->errors(),               
                                                     'message' => 'Erreur de validation'            
                                                     ], 422)       
                                                      );   
                                                       } }