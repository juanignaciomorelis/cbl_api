<?php

namespace App\Http\Requests\ClickHouse;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\DashboardWidgetHelper;
use Illuminate\Foundation\Http\FormRequest;

class SalesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        DashboardWidgetHelper::validateWidgetEnabled('getSales');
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

