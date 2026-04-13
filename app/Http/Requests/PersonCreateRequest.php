<?php

namespace App\Http\Requests;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;
use App\Models\City;
use App\Models\ConfiguracionUsuario;
use App\Models\PriceList;
use App\Models\Province;
use App\Repositories\Mssql\PersonaRepository;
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
        return true;
    }

    protected function failedAuthorization()
    {
        throw new ContabiliumException('UNAUTHORIZED');
    }

    public function rules()
    {
        $country = JWTAuth::country() ?? $this->input('countryId');
        $documentType = $this->input('documentType');
        $documentTypes = config("user.documentType.{$country}") ?? config('user.documentType.ar');

        if ($documentType === 'DNI' || $documentType === 'CI') {
            $documentNumberRules = 'nullable|digits_between:1,20';
        } else {
            $documentRules = 'required|';
            switch ($country) {
                case 'cl':
                    $documentRules .= 'regex:/^\d{7,8}[0-9Kk]$/';
                    break;
                case 'uy':
                case 'Uruguay':
                    $documentRules .= 'digits_between:8,12';
                    break;
                case 'py':
                    $documentRules .= 'digits_between:8,9';
                    break;
                default:
                    $documentRules .= 'integer|digits:11';
                    break;
            }
            $documentNumberRules = $documentRules;
        }

        $rules = [
            'socialReason' => 'required|string|max:200',
            'documentNumber' => $documentNumberRules,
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
        $country = JWTAuth::country() ?? $this->input('countryId');
        $countryDb = $country;
        $documentNumber = $this->input('documentNumber');
        $provinceId = $this->input('provinceId');
        $cityId = $this->input('cityId');
        $documentType = $this->input('documentType');
        $priceListId = $this->input('priceListId');

        $shouldValidateDuplicate = !$this->allowDuplicateDocument();

        if ($shouldValidateDuplicate && $documentNumber !== null && $documentNumber !== '') {
            $this->validateDocumentDuplicate($documentNumber, strtoupper($documentType));
        }
        
        if ($documentNumber !== null && $documentNumber !== '') {
            if ($country === 'cl' && $documentType === 'RUT') {
                if (!$this->chileRutValidation($documentNumber)) {
                    throw new ContabiliumException('INVALID_CHILE_RUT');
                }
            } elseif ($country === 'uy' && $documentType === 'RUT') {
                if (!$this->uruguayCiValidation($documentNumber)) {
                    throw new ContabiliumException('INVALID_URUGUAY_CI');
                }
            } elseif ($country === 'py' && $documentType === 'RUC') {
                if (!$this->paraguayRucValidation($documentNumber)) {
                    throw new ContabiliumException('CUIT_LENGTH_ERROR');
                }
            } else {
                if (!$this->cuitValidation($documentNumber) && $documentType === 'CUIT') {
                    throw new ContabiliumException('CUIT_LENGTH_ERROR');
                }
            }
        }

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

        if ($priceListId !== null && $priceListId !== '') {
            $priceList = PriceList::where('IDListaPrecio', $priceListId)->first();
            if (!$priceList) {
                throw new ContabiliumException('PRICE_LIST_SELECTED_NOT_FOUND');
            }
        }
    }

    public function allowDuplicateDocument()
    {
        if (JWTAuth::country() === 'ar') {
            return false;
        }
        $value = ConfiguracionUsuario::on(JWTAuth::country())
            ->where([['Nombre', 'PermiteMismoNroFiscal'], ['IDUsuario', JWTAuth::id()]])
            ->value('Valor');

        if ($value === null) {
            return false;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true'], true);
        }

        return false;
    }

    public function validateDocumentDuplicate(string $documentNumber, string $documentType)
    {
        $documentNumberNormalized = trim((string) $documentNumber);
        $duplicate = resolve(PersonaRepository::class)->findPersonaByDocument($documentNumberNormalized, false);
        if ($duplicate) {
            throw new ContabiliumException('USER_'.$documentType.'_ALREADY_EXISTS');
        }
    }

    public function failedValidation(Validator $validator)
    {
        throw new ContabiliumValidatorException($validator);
    }
}

