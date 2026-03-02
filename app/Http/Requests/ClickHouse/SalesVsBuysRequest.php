<?php

namespace App\Http\Requests\ClickHouse;

use App\Http\Helper\DashboardWidgetHelper;
use Illuminate\Foundation\Http\FormRequest;

class SalesVsBuysRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        DashboardWidgetHelper::validateWidgetEnabled('salesVsBuys');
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

