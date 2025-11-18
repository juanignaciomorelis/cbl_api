<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Http\FormRequest;

class UnitsSoldRequest extends FormRequest
{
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
        
        // Si es usuario adicional tipo B, debe tener el rol requerido
        if ($jwtDecode->is_additional && $jwtDecode->user_type === "B") {
            if (!JWTAuth::hasRole([2]) && !JWTAuth::hasRole([8]) && !JWTAuth::hasRole([4])) { // ROL_CUSTOMERS_SALES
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
            'reportCurrency' => 'sometimes|string|in:ARS,USD,EUR',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'reportCurrency.in' => 'La moneda de reporte debe ser ARS, USD o EUR',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'reportCurrency' => $this->input('reportCurrency', 'ARS'),
        ]);
    }
}
