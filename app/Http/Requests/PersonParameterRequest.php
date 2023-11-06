<?php

namespace App\Http\Requests;

use App\Traits\ParametersValidations;
use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumException;

class PersonParameterRequest extends FormRequest
{
    use ParametersValidations;
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */

    private $entity = "people";

    public function authorize()
    {
        return true;
    }

    public function prepareForValidation(){
        if($this->query()["type"] ?? null)
            $this->checkType();
        
        $this->checkRouteParameterInteger('person');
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

    private function financialIsNumeric($id) {
        if (!is_numeric($id)) {
            throw new ContabiliumException('PARAMETER_VALUE_NOT_ALLOWED');
        }
    }
}
