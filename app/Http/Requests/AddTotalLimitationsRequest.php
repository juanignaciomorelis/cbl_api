<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use Illuminate\Validation\Rule;

class AddTotalLimitationsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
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
            //'type' => ['nullable', Rule::in(config('limitations.type'))]
            'type' => 'nullable|array',
            'type.*' => 'required_with:type|string|in:' . implode(',', config('limitations.type'))
        ];
    }
}
