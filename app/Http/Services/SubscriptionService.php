<?php
namespace App\Http\Services;

use App\Models\Subscription;
use App\Http\Services\Service;
use App\Models\SubscriptionDetail;

class SubscriptionService extends Service
{
    public function __construct(public Subscription $subscription, public SubscriptionDetail $subscriptionDetail) {}

    public function recalculateSubscription($conceptId, $unitPrice){
        $subscriptions = $this->getSubscriptionsByConcept($conceptId);
        
        if ($subscriptions->isNotEmpty()) {
            $subscriptions->each(function ($item) use ($unitPrice, $conceptId) {
                $total = 0;
    
                if ($item->detailsSubscriptions) {
                    $item->detailsSubscriptions->each(function ($detail) use ($unitPrice, &$total, $conceptId) {
                        if($detail->IDConcepto == $conceptId){
                            $this->updateSubscriptionDetails($detail->IDDetalle, $unitPrice);
                            $total += ($unitPrice - (($unitPrice * $detail->Bonificacion) / 100)) * $detail->Cantidad;
                        }
                    });
                }
    
                $this->updateSubscriptions($item->IDAbono, $total);
            });
        }
    }


    public function getSubscriptionsByConcept($conceptId){
        return $this->subscription
            ->with('detailsSubscriptions')
            ->whereHas('detailsSubscriptions', fn($query) => $query->where('IDConcepto', $conceptId))
            ->get();
    }


    private function updateSubscriptionDetails($detailsId, $unitPrice){
        $this->subscriptionDetail->where('IDDetalle', $detailsId)->update(['PrecioUnitario' => $unitPrice]);
    }


    private function updateSubscriptions($subscriptionId, $unitPrice){
        $this->subscription->where('IDAbono', $subscriptionId)->update(['PrecioUnitario' => $unitPrice]);
    }

}
