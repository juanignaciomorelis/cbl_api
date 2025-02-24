<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumException;
use Illuminate\Validation\Rule;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Contracts\Validation\Validator;

class PlanLimitAccessRequest extends FormRequest
{
    private bool $epagos;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        //if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return true;
    }

    public function prepareForValidation(){
        $this->epagos = false;
        if (strpos($this->path(), 'epagos')) $this->epagos = true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return ($this->epagos ? $this->rulesEpagos() : []) +
        [
            'nextPlan' => 'required|integer',
            'restartTotals' => 'nullable|bool'
        ];
    }
    
    public function passedValidation()
    {
        if ($this->epagos && $this->hash !== env('LIMITATIONS_EPAGOS_AUTH')) throw new ContabiliumException('UNAUTHORIZED');

        $plan = $this->epagos ? $this->planId : JWTAuth::plan();
        if($plan == $this->nextPlan) throw new ContabiliumException('LIMITATIONS_PLAN_SAME');
    }

    private function rulesEpagos() {
        return [
            'userId' => 'required|integer',
            'parentId' => 'nullable|integer',
            'planId' => 'required|integer',
            'country' => [Rule::in(config('countries.name_reverse')), 'required', 'string'],
            'hash' => 'string|required'
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}