<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Enums\Plans;
use Illuminate\Foundation\Http\FormRequest;

class MinimumStockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $jwtDecode = JWTAuth::decode();
        
        if ($jwtDecode->user_type === "C") {
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
        
        if ($jwtDecode->is_additional && $jwtDecode->user_type === "B") {
            if (!JWTAuth::hasRole([2]) || !JWTAuth::hasRole([8]) || !JWTAuth::hasRole([4])) {
                throw new ContabiliumException('USER_NOT_ALLOWED');
            }
        }
        
        if (isset($jwtDecode->plan_id) && (
            $jwtDecode->plan_id == Plans::Freemium->value || 
            $jwtDecode->plan_id == Plans::Basic->value || 
            $jwtDecode->plan_id == Plans::BasicNew->value ||
            $jwtDecode->plan_id == Plans::Standard->value ||
            $jwtDecode->plan_id == Plans::StandardNew->value)) {
            throw new ContabiliumException('USER_PLAN_NOT_ALLOWED');
        }
        
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [];
    }
}

