<?php
namespace App\Http\Services;

use App\Models\Subscription;
use App\Http\Services\Service;

class SubscriptionService extends Service{

    public function __construct(public Subscription $subscription){}

    public function recalculateSubscription($conceptId, $unitPrice){
    
        $subscriptions = $this->subscription->with('detailsSubscriptions')
            ->whereHas('detailsSubscriptions', fn ($query) =>
                $query->where('IDConcepto', $conceptId))
            ->get();
    
        if($subscriptions->count() > 0){

            $subscriptions->each(function ($item)  use ($unitPrice){
                $total = 0;
                if($item->detailSubscriptions){
                    $item->detailSubscriptions->each(function($detail)  use ($unitPrice, &$total){
                        $detail->PrecioUnitario = $unitPrice;
                        $total += ($detail->PrecioUnitario - (($detail->PrecioUnitario * $detail->Bonificacion) / 100)) * $detail->Cantidad;
                    });
                }

                $item->PrecioUnitario = $total;
                $item->save();
            });
        }
    }
}