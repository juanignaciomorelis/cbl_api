<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EntityRequest extends FormRequest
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
            'id'             => ['required', 'integer'],
            'baseBankId'     => ['required', 'integer'],
            'currencyId'     => ['required', 'integer'],
            'accountPlanId'  => ['required', 'integer'],
            'enabled'        => ['required', 'boolean'],
            'accountName'    => ['required', 'string'],
            'initialBalance' => ['required', 'integer'],
            'executive'      => ['nullable', 'string'],
            'address'        => ['nullable', 'string'],
            'phone'          => ['nullable', 'string'],
            'email'          => ['nullable', 'string'],
            'observations'   => ['nullable', 'string'],
            'type'           => ['nullable', 'string'],
            'actualBalance'  => ['required', 'decimal:2'] //float?
        ];
    }
    
}