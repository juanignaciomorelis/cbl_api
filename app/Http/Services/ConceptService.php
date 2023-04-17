<?php
namespace App\Http\Services;

use Illuminate\Support\Str;
use App\Http\Services\Service;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\ConceptStockService;
use App\Http\Services\PriceHistoricalService;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\PriceListRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\PriceHistoricalRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;

class ConceptService extends Service{

    public function __construct(
        public ConceptsRepository $repository,
        public ConfiguracionUsuarioRepository $userConfig,
        public InventariosRepository $inventories,
        public PriceListRepository $priceList,
        public PriceHistoricalRepository $priceHistorical,
        public ConceptStockService $conceptStock,
        public IntegrationPubConfigRepository $integrationPubConfig,
        ){}

    public function getConcepts($queryParams){
        $query = $this->repository->getConcepts($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

        return $query->get();
    }

    public function getConcept($id){
        $concept = $this->repository->getConcept($id);
        if(!$concept) throw new ContabiliumException('ENTITY_NOT_FOUND');
        return $concept;
    }

    public function storeConcept($payload){

        
        if($this->repository->duplicateSku($payload['Codigo'])->first()) throw new ContabiliumException('SKU_DUPLICATED');

        $comboItems = null;

        $this->sanitize($payload);

        if($payload["Tipo"] === "C")
            $this->setComboValues($payload["ComboItems"], $comboItems);

        if($payload["ComboItems"] ?? null ) unset($payload["ComboItems"]);

        $concept = $this->createSql($this->repository, $payload);
        
        if($payload["Tipo"] === "C")
            $concept->combo()->createMany($comboItems);

        $this->priceList->insertConceptProcedure($concept->IDConcepto);

        $this->createSql($this->priceHistorical , PriceHistoricalService::setPriceHistorical($concept));

        $this->conceptStock->createStockConcepts($concept);
            
        if($concept->Estado != "A")  $this->integrationPubConfig->updateIntegrationByConcept($concept->IDConcepto);
        
        return ["id" => $concept->IDConcepto];
    }

    protected function finalPrice($price, $iva, $priceWithIva = false){
        
        $decimals = $this->userConfig->getImportDecimals();
        $constIva = 1;

        if($iva > 0) 
            $constIva = $constIva + $iva / 100;

        $finalPrice = $priceWithIva ? ($price * $constIva) : ($price / $constIva);
        return round($finalPrice, $decimals);

    }

    protected function sanitize(&$payload){
        $finalPriceIVA = JWTAuth::user()->UsaPrecioFinalConIVA;
        $payload["PrecioAutomatico"] = ($payload["PrecioAutomatico"] ?? null && $payload["Tipo"] === "C") ? true : false;
        $payload["MostrarDetallado"] = ($payload["MostrarDetallado"] ?? null && $payload["Tipo"] === "C")  ? true : false;
        $payload["Visible"] = ($payload["Visible"] ?? null)  ? true : false;
        $payload["CostoInterno"] = $payload["CostoInterno"] ?? 0;
        $payload["PrecioFinal"] = $finalPriceIVA ? $payload["PrecioUnitario"] : $this->finalPrice($payload["PrecioUnitario"], $payload["Iva"], true);
        $payload["PrecioUnitario"] = $finalPriceIVA ? $this->finalPrice($payload["PrecioUnitario"], $payload["Iva"]) : $payload["PrecioUnitario"];
        $payload["Rentabilidad"] = $payload["Rentabilidad"] ?? 0; 
        $payload["Nombre"] = strtoupper($payload["Nombre"]);
        $payload["Codigo"] = strtoupper($payload["Codigo"]);
        $payload["IDUsuario"] = JWTAuth::id();
        $payload["IDPlanDeCuentaVentas"] = $payload["IDPlanDeCuentaVentas"] ??  null;
        $payload["IDPlanDeCuentaCompras"] = $payload["IDPlanDeCuentaCompras"] ??  null;
        $payload["IDPlanDeCuentaMercaderia"] = $payload["IDPlanDeCuentaMercaderia"] ??  null;
        $payload["FechaModificacionPrecio"] = date("Y-m-d H:i:s");
        $payload["Stock"] = 0;
        $payload["Observaciones"] = $payload["Observaciones"] ?? '';
        $payload["CodigoBarras"] = $payload["CodigoBarras"] ?? '';
        $payload["AplicaRG5329"] = $payload["AplicaRG5329"] ?? false;
        $payload["stockMinimo"] = $payload["stockMinimo"] ?? 0;
    }

    protected function setComboValues($combo, &$items){
        foreach($combo as $comboItem){
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => $comboItem["quantity"]];
        }
    }
}