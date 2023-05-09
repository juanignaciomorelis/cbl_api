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
                response()->json($errors['id'], 422)
            );
    }
    
    public function messages()
    {
        return [
                'id.unique_purchase_retail'       => ['code' => 'concept_associated_purchases', 'message' => 'Concept has associated purchases.'], //'No se puede eliminar por tener compras asociados',
                'id.unique_budget_detail'         => ['code' => 'concept_associated_budgets', 'message' => 'Concept has associated budgets.'], //'No se puede eliminar por tener presupuestos asociados',
                'id.unique_vouchers_detail'       => ['code' => 'concept_associated_vouchers', 'message' => 'Concept has associated vouchers.'], //'No se puede eliminar por tener comprobantes asociados',
                'id.unique_saleorder_detail'      => ['code' => 'concept_associated_ordersales', 'message' => 'Concept has associated order sales.'], //'No se puede eliminar por tener ordenes de venta asociadas',
                'id.unique_payments_detail'       => ['code' => 'concept_associated_subscription', 'message' => 'Concept has associated subscription.'], //'No se puede eliminar por tener abonos asociados',
                'id.unique_combo_concept'         => ['code' => 'concept_associated_combo', 'message' => 'Concept has associated combo.'], //'No se puede eliminar por estar asociado a combos',
                'id.unique_deliverynote_detail'   => ['code' => 'concept_associated_invoices', 'message' => 'Concept has associated invoices.'], //'No se puede eliminar por estar asociado a remitos',
                'id.unique_purchaseorders_detail' => ['code' => 'concept_associated_orderspurchase', 'message' => 'Concept has associated orders purchase.'] //'No se puede eliminar por estar asociado a ordenes de compra'
               ];
    }
    
    protected function prepareForValidation()
    {
        $this->merge(['id' => $this->route('concept')]);
    }
}