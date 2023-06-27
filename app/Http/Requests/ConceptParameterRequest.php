<?php

namespace App\Http\Requests;

use App\Traits\ParametersValidations;
use App\Exceptions\ContabiliumException;
use Illuminate\Foundation\Http\FormRequest;

class ConceptParameterRequest extends FormRequest
{
    use ParametersValidations;

    private $entity = "concepts";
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
        $this->checkRouteParameterInteger('concept');
        $this->checkSelect();
        $this->checkDistinct();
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
