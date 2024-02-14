<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumValidatorException;

class LabelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        //Definir permisologia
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
            'printer' => 'string',
            'barcodeFormat' => 'string',
            'labelQuantity' => 'integer|nullable',
            'labelSize' => 'array|nullable',
            'dataFields' => 'array',
            'dataFields.*.id' => 'array',
            'dataField.*.id.*.name' => 'string',
            'dataField.*.id.*.sku' => 'string',
            'dataField.*.id.*.price' => 'decimal:0,3',
            'dataField.*.id.*.barcode' => 'string',
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}
