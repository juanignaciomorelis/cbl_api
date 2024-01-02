<?php

namespace App\Http\Requests;

use App\Traits\ParametersValidations;
use Illuminate\Foundation\Http\FormRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

class AttributeParametersRequest extends FormRequest
{
    use ParametersValidations;

    private $entity = "attributes";
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39])) || JWTAuth::hasPlan("Basic")) 
            throw new ContabiliumException('UNAUTHORIZED');
        
        return true;
    }

    public function __construct(public $map = null){
        $this->map = require(app_path("Validations/{$this->entity}.php"));
    }

    public function prepareForValidation(){
        $this->checkRouteParameterInteger('attribute');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return $this->map["params"];
    }
}
