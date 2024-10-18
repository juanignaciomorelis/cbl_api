<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Contracts\Validation\Validator;
use App\Exceptions\ContabiliumValidatorException;

class BudgetPdfRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(){
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([54,55])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function prepareForValidation(){
        if(!Str::isJson($this->content)) throw new ContabiliumException("JSON_NOT_VALID");
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules() {
        if(isset($this->id)) return [];
        
        return [
            // Validaciones para el header
            'header' => 'required|array',

            //Persona
            'header.person' => 'required|array',
            'header.person.businessName' => 'required|string|max:200',
            'header.person.provinceId' => 'required|integer',
            'header.person.address' => 'nullable|string|max:100',
            'header.person.cityId' => 'required|integer',
            'header.person.phone' => 'nullable|string|max:50',
            'header.person.ivaCondition' => 'required|string|max:50',
            'header.person.documentType' => 'required|string|max:15',
            'header.person.documentNº' => 'required|string|max:20',
            'heade.person.seller' => 'nullable|string|email|max:128',
            'header.person.salesCondition' => 'required|string|max:500',

            //Presupuesto
            'header.budget' => 'required|array',
            'header.budget.Nº' => 'required|string|max:8', //En la base de datos son 4?
            'header.budget.dischargeDate' => 'required|date_format:d/m/Y',
            'header.budget.validityDate' => 'required|date_format:d/m/Y',

            // Validaciones para los budgets
            'budgets' => 'required|array',
            'budgets.*.quantity' => 'required|numeric|min:1|decimal:0,4',
            'budgets.*.description' => 'required|string|max:500',
            'budgets.*.unitPrice' => 'required|numeric|decimal:0,3',
            'budgets.*.code' => 'nullable|string|max:50',
            'budgets.*.bonus' => 'nullable|numeric|min:0',
            'budgets.*.iva' => ['required','numeric','min:0',Rule::in(config('iva.'.JWTAuth::country())),],

            // Validaciones para el footer
            'footer' => 'required|array',
            'footer.currencySymbol' => 'required|string|max:50',
            'footer.netAmount' => 'required|numeric|min:0|decimal:0,3',
            'footer.nonTaxed' => 'required|numeric|min:0|decimal:0,3',
            'footer.ivaAmount' => 'required|numeric|min:0|decimal:0,3',
            'footer.total' => 'required|numeric|min:0|decimal:0,3',
            'footer.observations' => 'nullable|string|max:500',
            'footer.exchangeRate' => 'nullable|numeric|decimal:0,3',
            'footer.currencyId' => 'nullable|integer',
        ];
    }

    public function failedValidation(Validator $validator){
        throw new ContabiliumValidatorException($validator);
    }
}
