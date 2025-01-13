<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use App\Exceptions\ContabiliumValidatorException;
use Illuminate\Validation\Rule;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\LimitationsMongoRepository;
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
        $limitation = (new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country()))->getSpecificLimitation('productLabels');
        if((JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) && $limitation) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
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

        return [
            'printer' => ['required','string', Rule::in(config('labels.printers'))],
            'labelQuantity' => 'required|integer',
            'labelSize' => Rule::when(!$csv, 'required|array', 'nullable'),
            'labelSize.width' => Rule::when(!$csv,['required' , 'integer', Rule::in(config('labels.sizeConfig.width'))],'nullable'),
            'labelSize.height' => Rule::when(!$csv,['required' , 'integer', Rule::in(config('labels.sizeConfig.height'))],'nullable'),
            'barcodeFormat' => Rule::when(!$csv, ['required', Rule::in(config('labels.barcodes'))], 'nullable'),
            'dataField' => 'required|array|max:1000',
            'dataField.*.currencySymbol' => 'required|string',
            'dataField.*.name' => 'nullable|string',
            'dataField.*.code' => 'nullable|string',
            'dataField.*.price' => 'nullable|numeric|min:0|decimal:0,3',
            'dataField.*.barcode' => 'nullable|string',
        ];
    }

    public function passedValidation(){
        foreach ($this->dataField as $data){
            if(isset($data['code']) ||isset($data['name']) ||isset($data['price']) ||isset($data['barcode'])) continue;
            throw new ContabiliumException("LABEL_NO_DATA");
        }
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}
