<?php

namespace App\Http\Requests;

use App\Traits\ParametersValidations;
use Illuminate\Foundation\Http\FormRequest;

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
