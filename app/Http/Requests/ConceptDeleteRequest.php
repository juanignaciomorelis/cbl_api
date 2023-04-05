<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ConceptDeleteRequest extends FormRequest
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
            'id' => [
                     'unique_purchase_retail', 
                     'unique_budget_detail', 
                     'unique_vouchers_detail',
                     'unique_saleorder_detail',
                     'unique_payments_detail',
                     'unique_combo_concept',
                     'unique_deliverynote_detail',
                     'unique_purchaseorders_detail'
                    ]
        ];
    }
    
    protected function failedValidation(Validator $validator)
    {
        $errors = (new ValidationException($validator))->errors();
            throw new HttpResponseException(
                response()->json(['data' => $errors], 422)
            );
    }
    
    public function messages()
    {
        return [
                'id.unique_purchase_retail'       => 'No se puede eliminar por tener compras asociados',
                'id.unique_budget_detail'         => 'No se puede eliminar por tener presupuestos asociados',
                'id.unique_vouchers_detail'       => 'No se puede eliminar por tener comprobantes asociados',
                'id.unique_saleorder_detail'      => 'No se puede eliminar por tener ordenes de venta asociadas',
                'id.unique_payments_detail'       => 'No se puede eliminar por tener abonos asociados',
                'id.unique_combo_concept'         => 'No se puede eliminar por estar asociado a combos',
                'id.unique_deliverynote_detail'   => 'No se puede eliminar por estar asociado a remitos',
                'id.unique_purchaseorders_detail' => 'No se puede eliminar por estar asociado a ordenes de compra'
               ];
    }
    
    protected function prepareForValidation()
    {
        $this->merge(['id' => $this->route('concept')]);
    }
}