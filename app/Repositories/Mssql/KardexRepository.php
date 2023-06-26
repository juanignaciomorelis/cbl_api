<?php
namespace App\Repositories\Mssql;

use App\Models\Kardex;
use App\Enums\MoveType;
use App\Models\Concept;
use App\Traits\CrudTrait;
use App\Models\PriceHistorical;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\ConceptsStockRepository;

class KardexRepository{

    use CrudTrait;

    public function saveKardex(
        $concept = null, 
        $quantity = 0,
        $voucher = null,
        $moveType = null){
        
        $pmp = 1;
        $procedure = fn($statement) => DB::select("select dbo.{$statement}(?,?) as pmp", [$concept->IDConcepto, date("Y-m-d H:i:s")])[0]->pmp;

        if($concept->Tipo === "P")
            $pmp = $procedure("ObtenerPrecioMedioPonderado");
        if($concept->Tipo === "C")
            $pmp = $procedure("ObtenerPrecioMedioPonderadoCombo");
        
        $stockRepository = new ConceptsStockRepository;
        $totalStock = $stockRepository->getTotalStock($concept)["stock"];

        if($moveType === "ActualizacionCosto")
            $this->updateCost($totalStock, $concept, $pmp);

    }

    public function updateCost($totalStock, $concept, $pmp){
        
        $pmpFinal = $concept->CostoInterno;
        
        if($totalStock > 0)
            $pmpFinal = round(($pmp + $concept->CostoInterno) / 2, JWTAuth::user()->config()->where("Nombre", "CantidadDecimalesImporte")->first()?->Valor );  
        
        Transactions::createSql(new Kardex,[
            "Fecha" => date("Y-m-d H:i:s"),
            "IDUsuario" => JWTAuth::id(),
            "IDConcepto" => $concept->IDConcepto,
            "TipoMovimiento" => MoveType::ACT->value,
            "IDComprobante" => null,
            "Cantidad" => 0,
            "StockGlobal" => $totalStock,
            "PrecioUnitario" => $concept->CostoInterno,
            "PPP" => $pmpFinal
        ]);
    }

    public function reprocessPPP($conceptId){
        $kardex = Kardex::where("IDConcepto", $conceptId)
            ->where('Fecha', '>=', date('Y-m-d H:i:s'))
            ->orderBy('Fecha')
            ->get();
    
        if($kardex->count() > 0){

            $historicalPrice = PriceHistorical::where('IDConcepto', $conceptId)->user()->get();
            $internalCost = Concept::where('IDConcepto', $conceptId)->first()?->CostoInterno;

            $pmp = null;
            $total = null;
            $quantity = null;
            $unitPrice = null;
            $totalAux = null;
                   
            $previousKardex = Kardex::where('IDConcepto', $conceptId)
                ->where('Fecha', '<', date('Y-m-d H:i:s'))
                ->orderBy('Fecha', 'desc')
                ->first();
            
            foreach($kardex as $item) {
                if(!$previousKardex){
                    $quantity = $item->Cantidad;
                    $total = $item->StockGlobal;
                    $pmp = $item->PPP;
                    $unitPrice = $item->PrecioUnitario;
                }
                
                if($previousKardex){
                    $quantity = $previousKardex->Cantidad;
                    $total = $previousKardex->StockGlobal;
                    $pmp = $previousKardex->PPP;
                    $unitPrice = $pmp;

                    //refactor usar enum para los tipos
                    if($item->TipoMovimiento === "Compra"){}
                    else if($item->TipoMovimiento === "Comprobante"){}
                    else
                        $totalAux = $item->Cantidad;
                    
                    $total = $totalAux;
                }

                $quantity = $item->Cantidad;

                if($total == 0){
                    if($historicalPrice->count() > 0){
                        $hPrice = $historicalPrice->where("Fecha", '<=', $item->Fecha)->sortByDesc("Fecha")->first();

                        if($hPrice){
                            $pmp = $unitPrice = $hPrice->CostoInterno ?? $internalCost;
                        }else{
                            $pmp = $unitPrice = $internalCost;
                        }
                    }else{
                        $unitPrice = $internalCost;
                        $pmp = $internalCost;
                    }
                }
                
                $item->StockGlobal = $total;
                $item->PrecioUnitario = $unitPrice;
                $item->PPP = $pmp;
                
                Kardex::where('IDKardex', $item->IDKardex)->update([
                    "StockGlobal" => $total,
                    "PrecioUnitario" => $unitPrice,
                    "PPP" => $pmp,
                ]);
            }
        }
    }
}
