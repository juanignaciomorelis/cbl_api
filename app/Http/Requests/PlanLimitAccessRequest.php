<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;

class PlanLimitAccessRequest extends FormRequest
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

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'actualPlan' => 'required|integer',
            'nextPlan' => 'required|integer',
        ];
    }
    
    public function passedValidation()
    {
        throw_if(($this->actualPlan != 6 || $this->nextPlan != 100), new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLANCCESS'));
    }
}
