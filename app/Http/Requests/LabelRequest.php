<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Validation\Rule;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Str;

class LabelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');    
        return true;
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
        if(empty($this->input('barcodeFormat'))) $this->merge(['barcodeFormat' => config('labels.barcodes.0')]); //C128
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $csv = ($this->printer == 'CSV');
        $barcodeRule = $this->barcodeFormat == 'C128' ? 'string|nullable' : 'int|nullable';

        return [
            'printer' => ['required','string', Rule::in(config('labels.printers'))],
            'labelQuantity' => 'required|integer',
            'labelSize' => Rule::when(!$csv, 'required|array', 'nullable'),
            'labelSize.width' => ['required' , 'integer', Rule::in(config('labels.sizeConfig.width'))],
            'labelSize.height' => ['required', 'integer', Rule::in(config('labels.sizeConfig.height'))],
            'barcodeFormat' => Rule::when(!$csv, ['required', Rule::in(config('labels.barcodes'))], 'nullable'),
            'dataField' => 'required|array',
            'dataField.*.currencySymbol' => 'required|string',
            'dataField.*.name' => 'string',
            'dataField.*.sku' => 'string',
            'dataField.*.price' => 'nullable|numeric|min:0|decimal:0,3',
            'dataField.*.barcode' => Rule::when(!$csv, $barcodeRule, 'nullable')
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }


    public function passedValidation()
    {
        $barcodeOptions = $this->barcodeLengths($this->barcodeFormat);

        foreach($this->dataField as $label) {
            
            $barcodeCount = strlen($label['barcode']);
            
            if($barcodeCount == 0) continue;

            if($this->barcodeFormat == config('labels.barcodes')[0]) {
                if($barcodeCount > $barcodeOptions['length']) unset($label['barcode']);
            }
            
        }
    }
    
    private function barcodeLengths($format) {
        return match($format) {
             'C128'  => config('labels.barcodeOptions.C128'),
             'EAN8'  => config('labels.barcodeOptions.EAN8'),
             'EAN13' => config('labels.barcodeOptions.EAN13'),
             'UPC'   => config('labels.barcodeOptions.UPC')
         };
    }
}
