<?php
namespace App\Http\Services;

use App\Http\Services\PriceService;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ConceptPriceRepository;

class ConceptPriceService extends Service {

    public function __construct(
        public ConceptPriceRepository $conceptPrice,
        public PriceService $price){}

    public function updateConcept($conceptId){
        $conceptPrices = $this->conceptPrice->getConceptPrice($conceptId);

        $conceptPrices->each(function($item) {
            $percent = $item->priceList?->Porcentaje;
            $price = $item->concept->PrecioUnitario;
            
            if($percent > 0)
                $item->Precio = ($price + ($price * $percent / 100));
            else
                $item->Precio = ($price - ($price * ($percent * -1) / 100));

            if($rounding = JWTAuth::user()->rounding()->first()?->Numero)
                $item->Precio = (round($item->Precio / $rounding) * $rounding);
            
            $item->PrecioFinal = $this->price->finalPrice($item->Precio, $item->concept->Iva, true);

            $item->save();
        });
    }
}