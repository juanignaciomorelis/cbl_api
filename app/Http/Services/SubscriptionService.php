<?php
namespace App\Http\Services;

use App\Models\Subscription;
use App\Http\Services\Service;
use App\Models\SubscriptionDetail;

class SubscriptionService extends Service
{
    public function __construct(public Subscription $subscription) {}

    public function recalculateSubscription($conceptId, $unitPrice){
        $subscriptions = $this->getSubscriptionsByConcept($conceptId);
        
        if ($subscriptions->isNotEmpty()) {
            $subscriptionIds = [];
            $subscriptionDetailsUpdates = [];

            $subscriptions->each(function ($item) use ($unitPrice, &$subscriptionIds, &$subscriptionDetailsUpdates) {
                $total = 0;
    
                if ($item->detailsSubscriptions) {
                    $item->detailsSubscriptions->each(function ($detail) use ($unitPrice, &$total, &$subscriptionDetailsUpdates) {
                        $newPrice = ($unitPrice - (($unitPrice * $detail->Bonificacion) / 100)) * $detail->Cantidad;
    
                        $subscriptionDetailsUpdates[] = [
                            'IDDetalle' => $detail->IDDetalle,
                            'PrecioUnitario' => $newPrice
                        ];
    
                        $total += $newPrice;
                    });
                }
    
                $subscriptionIds[] = [
                    'IDAbono' => $item->IDAbono,
                    'PrecioUnitario' => $total
                ];
            });
            
            if ($subscriptionDetailsUpdates) $this->updateSubscriptionDetails($subscriptionDetailsUpdates);
            if ($subscriptionIds) $this->updateSubscriptions($subscriptionIds);
        }
    }


    public function getSubscriptionsByConcept($conceptId){
        return $this->subscription
            ->with('detailsSubscriptions')
            ->whereHas('detailsSubscriptions', fn($query) => $query->where('IDConcepto', $conceptId))
            ->get();
    }


    private function updateSubscriptionDetails($subscriptionsDetails){
        foreach ($subscriptionsDetails as $subscriptionDetail) {
            SubscriptionDetail::where('IDDetalle', $subscriptionDetail['IDDetalle'])
                ->update(['PrecioUnitario' => $subscriptionDetail['PrecioUnitario']]);
        }
    }


    private function updateSubscriptions($subscriptions){
        foreach ($subscriptions as $subscription) {
            Subscription::where('IDAbono', $subscription['IDAbono'])
                ->update(['PrecioUnitario' => $subscription['PrecioUnitario']]);
        }
    }

}
