<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class DashboardConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'configuration' => 'required|array|min:1',
            'configuration.*.widgetName' => 'required|string',
            'configuration.*.filters' => 'sometimes|array',
            'configuration.*.filters.period' => 'sometimes|integer|min:1',
            'configuration.*.filters.channels' => 'sometimes|array',
            'configuration.*.filters.channels.*' => 'string',
            'configuration.*.filters.currentMonth' => 'sometimes|integer',
            'configuration.*.grid' => 'sometimes|array',
            'configuration.*.grid.row' => 'sometimes|integer|min:0',
            'configuration.*.grid.col' => 'sometimes|integer|min:0',
            'configuration.*.grid.colSpan' => 'sometimes|integer|min:1',
            'configuration.*.grid.rowSpan' => 'sometimes|integer|min:1',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'error' => 'Validation failed',
            'messages' => $validator->errors()
        ], 400));
    }
}

