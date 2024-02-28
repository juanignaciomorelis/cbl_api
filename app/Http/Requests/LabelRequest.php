<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Validation\Rule;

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
        $csv = ($this->printer == 'CSV Para Impresoras');
        return [
            'printer' => 'required|string',
            'labelQuantity' => 'required|integer',
            'labelSize' => Rule::when(!$csv, 'required|array', 'nullable'),
            'barcodeFormat' => Rule::when(!$csv, 'required|string', 'nullable'),
            'dataField' => 'required|array',
            'dataField.*.name' => 'string',
            'dataField.*.sku' => 'string',
            'dataField.*.currencySymbol' => 'string',
            'dataField.*.price' => 'decimal:0,3',
            'dataField.*.barcode' => Rule::when(!$csv, $this->barcodeValidation(), 'nullable')
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }

    private function barcodeValidation(){
        if (!config('labels.barcodes.'.$this->barcodeFormat)) throw new ContabiliumException("BARCODE_FORMAT_NOT_FOUND");

        if ($this->barcodeFormat == 'C128 Auto') $rule = 'nullable|string';
        if ($this->barcodeFormat != 'C128 Auto') $rule = 'nullable|integer';

        return $rule;
    }
}
