<?php

namespace App\Providers;

use App\Models\BudgetDetail;
use App\Models\ComboConcept;
use App\Models\PaymentsDetail;
use App\Models\PurchaseRetail;
use App\Models\VouchersDetail;
use App\Models\SaleOrderDetail;
use App\Models\DeliveryNoteDetail;
use App\Models\PurchaseOrdersDetail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Validator;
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

        JsonResource::withoutWrapping();

    }
}