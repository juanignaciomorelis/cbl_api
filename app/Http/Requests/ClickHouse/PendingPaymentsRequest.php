<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\DashboardWidgetHelper;
use App\Providers\Addons\Facades\JWTAuth;
use App\Enums\Plans;
use Illuminate\Foundation\Http\FormRequest;

class PendingPaymentsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        DashboardWidgetHelper::validateWidgetEnabled('pendingPayments');
        
        // Validar plan - no permitir planes básicos
        $jwtDecode = JWTAuth::decode();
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

