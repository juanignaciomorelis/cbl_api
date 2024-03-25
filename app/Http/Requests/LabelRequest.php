<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Validation\Rule;

class LabelRequest extends FormRequest
{
    public function authorize()
    {
        //Definir permisologia
        return true;
    }

    public function prepareForValidation(){
        if(empty($this->input('barcodeFormat'))) $this->merge(['barcodeFormat' => config('labels.barcodes.0')]); //C128
    }
    
    public function rules()
    {
        return[
            'barcodeFormat' => ['required', Rule::in(config('labels.barcodes'))],
            'labelQuantity' => 'required|integer',
            'labelSize' => 'required|array',
            'labelSize.width' => ['required' , 'integer', Rule::in(config('labels.labelSize.width'))], //[Rule::in(config('labels.labelSize.width')), 'required', 'integer'],
            'labelSize.height' => ['required', 'integer', Rule::in(config('labels.labelSize.height'))],
            'printer' => ['required','string', Rule::in(config('labels.printers'))],
            'labels' => 'required|array',
            'labels.*.name' => 'string|nullable',
            'labels.*.sku' => 'string|nullable',
            'labels.*.currencySymbol' => 'required|string',
            'labels.*.price' => 'nullable|numeric|min:0|decimal:0,3',
            'labels.*.barcode' => ['nullable', Rule::when($this->barcodeFormat == config('labels.barcodes.0'), 'string', 'integer')]
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
    
    public function passedValidation()
    {
        $barcodeOptions = $this->barcodeLengths($this->barcodeFormat);

        foreach($this->labels as $label) {

            $barcodeCount = strlen($label['barcode']);
            $barcodeControl = substr($label['barcode'], -1);
            
            if($barcodeCount == 0) continue;

            if($this->barcodeFormat == config('labels.barcodes')[0]) {
                if($barcodeCount > $barcodeOptions['length']) throw new ContabiliumException('LABEL_BARCODE_LENGTH_MAX');
            } else {
                if($barcodeCount != $barcodeOptions['length']) throw new ContabiliumException('LABEL_BARCODE_LABEL_LENGTH_DISTINC');
                if($barcodeControl != $barcodeOptions['ctr']) throw new ContabiliumException('LABEL_BARCODE_LABEL_CONTROLNUMBER_DISTINCT');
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