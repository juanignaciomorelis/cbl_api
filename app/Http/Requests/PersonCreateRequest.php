<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Models\City;
use App\Models\PriceList;
use App\Models\Province;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use App\Traits\CuitTrait;
use App\Providers\Addons\Facades\JWTAuth;

class PersonCreateRequest extends FormRequest
{
    use CuitTrait;
    
    public function authorize()
    {
        return true; // La autorización se maneja con el middleware auth
    }

    protected function failedAuthorization()
    {
        throw new ContabiliumException('UNAUTHORIZED');
    }

    public function rules()
    {
        $country = JWTAuth::country() ?? $this->input('countryId');
        $documentType = $this->input('documentType');
        $documentRequired = $documentType === 'DNI';

        // Reglas específicas para CUIT/RUT/CI según país (documentNumber solo requerido si documentType es DNI)
        $documentRules = $documentRequired ? 'required|' : 'nullable|';
        switch ($country) {
            case 'cl':
                $documentRules .= 'digits_between:7,10';
                break;
            case 'uy':
            case 'Uruguay':
                $documentRules .= 'digits_between:8,12';
                break;
            case 'py':
                $documentRules .= 'digits_between:8,9';
                break;
            default:
                // Argentina: DNI 7-8 dígitos, CUIT 11 dígitos. digits acepta string o numérico.
                $documentRules .= $documentType === 'DNI' ? 'digits_between:1,20' : 'integer|digits:11';
                break;
        }
        
        // Obtener tipos de documento permitidos según el país, por defecto Argentina
        $documentTypes = config("user.documentType.{$country}") ?? config('user.documentType.ar');
        
        // Reglas base comunes
        $rules = [
            'socialReason' => 'required|string|max:200',
            'documentNumber' => $documentRules,
            'ivaCondition' => [Rule::in(config('user.taxCategory')), 'required', 'string', 'max:5'],
            'personality' => [Rule::in(config('user.personality')), 'required', 'string', 'max:1'],
            'email' => 'nullable|string|email|max:128',
            'type' => [Rule::in(['C', 'P']), 'required', 'string', 'max:1'],
            'provinceId' => 'nullable|integer',
            'cityId' => 'nullable|integer',
            'address' => 'nullable|string|max:100',
            'floor' => 'nullable|string|max:10',
            'postalCode' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:50',
            'documentType' => [Rule::in($documentTypes), 'required', 'string', 'max:20'],
            'fantasyName' => 'nullable|string|max:200',
            'code' => 'nullable|string|max:50',
            'observations' => 'nullable|string',
            'priceListId' => 'nullable|integer',
            'countryId' => 'nullable|integer',
            'tags' => 'nullable|array|min:1',
        ];
        
        return $rules;
    }

    public function passedValidation()
    {
        // Get country from JWT or request
        $country = JWTAuth::country() ?? $this->input('countryId');
        $countryDb = $country;
        $documentNumber = $this->input('documentNumber');
        $provinceId = $this->input('provinceId');
        $cityId = $this->input('cityId');
        $documentType = $this->input('documentType');
        $priceListId = $this->input('priceListId');
        
        // Validate document based on country (solo si documentNumber fue enviado)
        if ($documentNumber !== null && $documentNumber !== '') {
            if ($country === 'cl') {
                // Chile: Validate RUT
                if (!$this->chileRutValidation($documentNumber)) {
                    throw new ContabiliumException('INVALID_CHILE_RUT');
                }
            } elseif ($country === 'uy' || $country === 'Uruguay') {
                // Uruguay: Validate CI
                if (!$this->uruguayCiValidation($documentNumber)) {
                    throw new ContabiliumException('INVALID_URUGUAY_CI');
                }
            } elseif ($country === 'py') {
                // Paraguay: Validate RUC
                if (!$this->paraguayRucValidation($documentNumber)) {
                    throw new ContabiliumException('CUIT_LENGTH_ERROR');
                }
            } else {
                // Other countries: Validate CUIT
                if (!$this->cuitValidation($documentNumber) && $documentType !== 'DNI') {
                    throw new ContabiliumException('CUIT_LENGTH_ERROR');
                }
            }
        }

        // Validar provincia y ciudad solo cuando se envían
        if ($provinceId !== null && $provinceId !== '') {
            $province = Province::on($countryDb)->where('IDProvincia', $provinceId)->first();
            if (!$province) {
                throw new ContabiliumException('USER_STATE_NOT_EXIST');
            }

            if ($cityId !== null && $cityId !== '') {
                $city = City::on($countryDb)->where('IDCiudad', $cityId)->first();
                if (!$city) {
                    throw new ContabiliumException('USER_CITY_NOT_EXIST');
                }
                if ($city->IDProvincia != $provinceId) {
                    throw new ContabiliumException('USER_CITYANDSTATE_NOT_MATCH');
                }
            }
        }

        // Validar que la lista de precios exista y esté asociada al usuario (PriceList tiene UserScope)
        if ($priceListId !== null && $priceListId !== '') {
            $priceList = PriceList::where('IDListaPrecio', $priceListId)->first();
            if (!$priceList) {
                throw new ContabiliumException('PRICE_LIST_SELECTED_NOT_FOUND');
            }
        }
    }

    public function failedValidation(Validator $validator)
    {
        throw new ContabiliumValidatorException($validator);
    }
}

