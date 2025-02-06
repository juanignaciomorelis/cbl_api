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
        //if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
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
            'nextPlan' => 'required|integer',
            'restartTotals' => 'nullable|bool'
        ];
    }
    
    public function passedValidation()
    {
        if(JWTAuth::plan() == $this->nextPlan) throw new ContabiliumException('LIMITATIONS_PLAN_SAME');
    }
}