<?php

namespace App\Providers;

use ReflectionFunction;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;
use App\Models\PurchaseRetail;
use App\Models\BudgetDetail;
use App\Models\VouchersDetail;
use App\Models\SaleOrderDetail;
use App\Models\PaymentsDetail;
use App\Models\ComboConcept;
use App\Models\DeliveryNoteDetail;
use App\Models\PurchaseOrdersDetail;
use Validator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\JsonResource;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //Validar ComprasDetalle
        Validator::extend('unique_purchase_retail', function ($attribute, $value, $parameters, $validator) {
            
            if(PurchaseRetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar PresupuestoDetalle
        Validator::extend('unique_budget_detail', function ($attribute, $value, $parameters, $validator) {
            
            if(BudgetDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar ComprobantesDetalle
        Validator::extend('unique_vouchers_detail', function ($attribute, $value, $parameters, $validator) {
            if(VouchersDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar OrdenVentaDetalle
        Validator::extend('unique_saleorder_detail', function ($attribute, $value, $parameters, $validator) {
            if(SaleOrderDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar OrdenVentaDetalle
        Validator::extend('unique_saleorder_detail', function ($attribute, $value, $parameters, $validator) {
            if(SaleOrderDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar AbonosDetalle
        Validator::extend('unique_payments_detail', function ($attribute, $value, $parameters, $validator) {
            if(PaymentsDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar ComboConceptos
        Validator::extend('unique_combo_concept', function ($attribute, $value, $parameters, $validator) {
            if(ComboConcept::where('IDConceptoItem', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar RemitoDetalle
        Validator::extend('unique_deliverynote_detail', function ($attribute, $value, $parameters, $validator) {
            if(DeliveryNoteDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
        
        //Validar OrdenesComprasDetalle
        Validator::extend('unique_purchaseorders_detail', function ($attribute, $value, $parameters, $validator) {
            if(PurchaseOrdersDetail::where('IDConcepto', $value)->count() > 0)
                return false;
        return true;
        });
    }
}