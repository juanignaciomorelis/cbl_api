<?php

namespace App\Http\Requests\ClickHouse;

use App\Http\Helper\DashboardWidgetHelper;
use Illuminate\Foundation\Http\FormRequest;

class VatPositionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        DashboardWidgetHelper::validateWidgetEnabled('vatPosition');
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'currentMonth' => 'sometimes|boolean',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'currentMonth' => filter_var($this->input('currentMonth', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }
}

