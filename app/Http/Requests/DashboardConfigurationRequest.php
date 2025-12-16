<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use App\Enums\Plans;

class DashboardConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $planId = JWTAuth::plan();
        
        // Validar que el plan no esté restringido
        if ($planId !== null && (
            $planId == Plans::Freemium->value || 
            $planId == Plans::Basic->value || 
            $planId == Plans::BasicNew->value ||
            $planId == Plans::Standard->value ||
            $planId == Plans::StandardNew->value)) {
            throw new ContabiliumException('USER_PLAN_NOT_ALLOWED');
        }
        
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'resetDashboard' => 'sometimes|boolean',
        ];

        // Si resetDashboard no es true, entonces configuration es requerido
        // Laravel convierte automáticamente '1', 1, 'true', 'on', 'yes' a true con la regla boolean
        $resetDashboard = filter_var($this->input('resetDashboard', false), FILTER_VALIDATE_BOOLEAN);
        if (!$resetDashboard) {
            $rules['configuration'] = 'required|array|min:1';
            $rules['configuration.*.widgetName'] = 'required|string';
            $rules['configuration.*.isVisible'] = 'sometimes|boolean';
            $rules['configuration.*.planRestricted'] = 'sometimes|boolean';
            $rules['configuration.*.filters'] = 'sometimes|array';
            $rules['configuration.*.filters.period'] = 'sometimes|string';
            $rules['configuration.*.filters.channels'] = 'sometimes|array';
            $rules['configuration.*.filters.channels.*'] = 'array';
            $rules['configuration.*.filters.currentMonth'] = 'sometimes|integer';
            $rules['configuration.*.grid'] = 'sometimes|array';
            $rules['configuration.*.grid.row'] = 'sometimes|nullable|integer|min:0';
            $rules['configuration.*.grid.col'] = 'sometimes|nullable|integer|min:0';
            $rules['configuration.*.grid.colSpan'] = 'sometimes|integer|min:1';
            $rules['configuration.*.grid.rowSpan'] = 'sometimes|integer|min:1';
        }

        return $rules;
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'error' => 'Validation failed',
            'messages' => $validator->errors()
        ], 400));
    }
}

