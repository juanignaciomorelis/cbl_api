<?php
namespace App\Repositories\Mssql;

use App\Models\Kardex;
use App\Enums\MoveType;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\CrudTrait;

class KardexRepository extends Kardex{

    use CrudTrait;

    public function __construct(
        public ConceptsStockRepository $stockRepository
    ) { parent::__construct(); }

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

        $totalStock = $this->stockRepository->getTotalStock($concept)["stock"];

        if($moveType === "ActualizacionCosto")
            $this->updateCost($totalStock, $concept, $pmp);

    }

    public function updateCost($totalStock, $concept, $pmp){
        
        $pmpFinal = $concept->CostoInterno;
        
        if($totalStock > 0)
            $pmpFinal = round(($pmp + $concept->CostoInterno) / 2, JWTAuth::user()->config()->where("Nombre", "CantidadDecimalesImporte")->first() );  
        
        $this->createModel()
        Kardex::create([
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
}