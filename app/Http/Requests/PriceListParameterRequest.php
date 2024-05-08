<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\ParametersValidations;
use Illuminate\Foundation\Http\FormRequest;

class PriceListParameterRequest extends FormRequest
{
    use ParametersValidations;

    private $entity = "price-list";

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([69,70,104])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function __construct(public $map = null)
    {
        $this->map = require(app_path("Validations/{$this->entity}.php"));
    }

    public function prepareForValidation()
    {
        $this->checkRouteParameterInteger('price-list');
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
