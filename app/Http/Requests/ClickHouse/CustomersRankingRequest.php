<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;

class CustomersRankingRequest extends FormRequest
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
        
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'limit' => 'sometimes|integer|min:1|max:50',
            'reportCurrency' => 'sometimes|string|in:ARS,USD,EUR',
            'period' => 'sometimes|string|in:lastWeek,currentMonth,last3Months,last6Months,currentYear',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'limit.max' => 'El límite no puede ser mayor a 50',
            'limit.min' => 'El límite debe ser al menos 1',
            'reportCurrency.in' => 'La moneda de reporte debe ser ARS, USD o EUR',
            'period.in' => 'El período debe ser uno de: lastWeek, currentMonth, last3Months, last6Months, currentYear',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'limit' => $this->input('limit', 5),
            'reportCurrency' => $this->input('reportCurrency', 'ARS'),
            'period' => $this->input('period', null),
        ]);
    }
}

