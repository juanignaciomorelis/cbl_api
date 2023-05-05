<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use Illuminate\Foundation\Http\FormRequest;

class ConceptParameterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    public function prepareForValidation(){
        if($this->route()->parameter('concept') ?? null){
            if(!filter_var($this->route()->parameter('concept'), FILTER_VALIDATE_INT))
                throw new ContabiliumException("INT_PARAMETER_INVALID");    
            if($this->route()->parameter('concept')  > 2147483647)
                throw new ContabiliumException("PARAMETER_OUT_RANGE");
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            //
        ];
    }
}
