<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\ParametersValidations;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class BudgetParameterRequest extends FormRequest
{
    use ParametersValidations;

    private $entity = "budget";

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([54,55])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function __construct(public $map = null)
    {
        $this->map = require(app_path("Validations/{$this->entity}.php"));
    }

    public function prepareForValidation()
    {
        $this->checkRouteParameterInteger('budget');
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

    protected function passedValidation(): void
    {
        if ($this->has('fromDate')) {
            $this->merge([
                'fromDate' => Carbon::createFromFormat('d/m/Y', $this->get('fromDate'))->format('Y-m-d')
            ]);
        }

        if ($this->has('toDate')) {
            $this->merge([
                'toDate' =>Carbon::createFromFormat('d/m/Y', $this->get('toDate'))->format('Y-m-d 23:59:59.000')
            ]);
        }

        if ($this->has('period') && !$this->has('fromDate')) {
            $this->merge([
                'fromDate' => Carbon::now()->subDays($this->get('period'))->format('Y-m-d')
            ]);
        }
        
        if ($this->has('dateValidity')) {
            $this->merge([
                'dateValidity' => Carbon::createFromFormat('d/m/Y', $this->get('dateValidity'))->format('Y-m-d')
            ]);
        }

    }
}
