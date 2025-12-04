<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Enums\Plans;
use Illuminate\Foundation\Http\FormRequest;

class PendingPaymentsRequest extends FormRequest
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
        
        // Validar plan - no permitir planes básicos
        if (isset($jwtDecode->plan_id) && (
            $jwtDecode->plan_id == Plans::Freemium->value || 
            $jwtDecode->plan_id == Plans::Basic->value || 
            $jwtDecode->plan_id == Plans::BasicNew->value)) {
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
            'limit' => 'sometimes|integer|min:1|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'limit.max' => 'El límite no puede ser mayor a 100',
            'limit.min' => 'El límite debe ser al menos 1',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'limit' => $this->input('limit', 5),
        ]);
    }
}

