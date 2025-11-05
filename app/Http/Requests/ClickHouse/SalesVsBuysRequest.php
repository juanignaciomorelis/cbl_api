<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;

class SalesVsBuysRequest extends FormRequest
{
    const ROL_PROVIDERS_SALES   = 1;
    const ROL_CUSTOMERS_SALES   = 2;
    const ROL_REPORTS           = 4;
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $jwtDecode = JWTAuth::decode();
        
        // Validar tipo de usuario - usuarios tipo C no tienen permisos
        if ($jwtDecode->user_type === "C") {
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
        
       // Si es usuario adicional tipo B, debe tener TODOS los roles requeridos
        if ($jwtDecode->is_additional && $jwtDecode->user_type === "B") {
            $requiredRoles = [self::ROL_CUSTOMERS_SALES, self::ROL_PROVIDERS_SALES, self::ROL_REPORTS];
            foreach ($requiredRoles as $role) {
                if (!JWTAuth::hasRole([$role])) {
                    throw new ContabiliumException('USER_NOT_ALLOWED');
                }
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
            'reportCurrency' => $this->input('reportCurrency', 'ARS'),
            'period' => $this->input('period', 'last6Months'),
        ]);
    }
}

