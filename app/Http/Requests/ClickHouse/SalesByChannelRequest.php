<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Enums\Plans;
use Illuminate\Foundation\Http\FormRequest;

class SalesByChannelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $jwtDecode = JWTAuth::user();
        
        // Validar tipo de usuario - usuarios tipo C no tienen permisos
        if ($jwtDecode->user_type === "C") {
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
        
        // Si es usuario adicional tipo B, debe tener el rol requerido
        if ($jwtDecode->is_additional && $jwtDecode->user_type === "B") {
            if (!JWTAuth::hasRole([2])) { // ROL_CUSTOMERS_SALES
                throw new ContabiliumException('USER_NOT_ALLOWED');
            }
        }
        
        // Validar plan - no permitir planes básicos y estándar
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
        return [
            'period' => 'sometimes|string|in:last3Months,last6Months,last12Months,thisMonth,lastMonth,thisYear,currentYear,currentMonth',
            'channelsId' => 'sometimes|string',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'period.in' => 'Period must be one of: last3Months, last6Months, last12Months, thisMonth, lastMonth, thisYear, currentYear, currentMonth',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'period' => $this->input('period', 'currentMonth'),
            'channelsId' => $this->input('channelsId', ''),
        ]);
    }
}

