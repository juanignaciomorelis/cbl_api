<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Repositories\Mssql\IntegrationRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\UsuariosAdicionalesRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
use App\Models\Receipt;
use App\Models\SalePoint;
use App\Models\Usuario;
use App\Models\Inventario;
use App\Models\SaleCondition;
use App\Models\Compras;
use App\Models\Concept;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LimitationService
{
    private int $userId;
    private string $country;
    private int $planId;
    private $limitationRepository;
    private $stockRepository;

    //Contadores
    private int $maxLimitUsage;
    private int $count;

    //Borrar stock
    private bool $delStock;

    public function __construct(int $userId, string $country, int $planId) {
        $this->userId = $userId;
        $this->country = $country;
        $this->planId = $planId;
        $this->limitationRepository = new LimitationsMongoRepository($userId, $country);
    }

    public function showLimitations(int $planId, $queryParams = []){
        $query = $this->getLimitation($planId);
        $limits = $this->mapResult($query);

        return isset($queryParams['limits'])
        ? $this->filterResult($limits, $queryParams['limits'])
        : $limits;
    }

    public function addTotalLimitationsCount($planId){
        //Comprobantes
        $receiptsCount = Receipt::count(); //Comprobantes de Venta
        $purchaseCount = Compras::on($this->country)->where('IDUsuario', $this->userId)->count(); //Comprobantes de Compra
        $invoiceTotalCount = $receiptsCount + $purchaseCount;

        $this->limitationRepository->synchronizeLimitations('invoice', $invoiceTotalCount, $planId);

        return ['count' => ['receipt' => $invoiceTotalCount]];
    }

    public function addLimitationUsage($info, int $planId){
        throw_if(isset($info['usage']) && (!is_numeric($info['usage']) || $info['usage'] < 0 || $info['usage'] > 2147483647),
            new ContabiliumException('LIMITATION_INCORRECT_PARAM')
        );

        $this->limitationRepository->addLimitationUsage($info['limitation'], $planId, ($info['usage'] ?? 1));
        return response(null, 200);
    }

    public function subtractLimitationUsage($info, int $planId) {
        throw_if(isset($info['usage']) && (!is_numeric($info['usage']) || $info['usage'] < 0 || $info['usage'] > 2147483647),
            new ContabiliumException('LIMITATION_INCORRECT_PARAM')
        );

        $this->limitationRepository->subtractLimitationUsage($info['limitation'], $planId, ($info['usage'] ?? 1));
        return response(null, 200);
    }
    
    public function changePlanLimitations($planId, $restartTotals = false){
        return $this->limitationRepository->changePlanAccessLimitation($planId, $restartTotals);
    }

    public function inactivateIntegrationsWithPublications(){
        $ids = $this->getIntegrations();
        if($ids) $this->deletePublications($ids);

        return response(null, 200);
    }

    public function inactivateAdditionalUsers(){
        $ids = $this->getAdditionalUser();
        $this->inactivateAdditionalUser($ids);

        return response(null, 200);
    }
    
    public function inactivateSalesPoint(){
        //Un usuario Freemium solo permite tener activo un punto de venta
        $salesPointActive = SalePoint::where('porDefecto', true)->get();
        $salesPoint = SalePoint::all()->sortBy('IDPuntoVenta');

        if ($salesPointActive->isNotEmpty()) {
            //Inactiva todos los puntos de venta menos el que tiene por defecto
            foreach($salesPoint as $point){
                if($point->IDPuntoVenta == $salesPointActive[0]->IDPuntoVenta){
                    $point->FechaBaja = null;
                    $point->PorDefecto = true;
                    $point->PorDefectoIntegraciones = true;
                    $point->save();
                } else {
                    $point->FechaBaja = (string)Carbon::now()->format('Y-m-d H:i:s');
                    $point->PorDefecto = false;
                    $point->PorDefectoIntegraciones = false;
                    $point->save();
                }
            }

            $limitationTotal = count($salesPointActive);
        } else {
            //Inactivar / borrado logico
            $limitationTotal = $this->limitationRepository->getLimitations()->limitations['salesPoints']['max'];
            
            //Inactiva todos los puntos de venta menos el primero
            $firstPoint = $salesPoint->first();
            $firstPoint->FechaBaja = null;
            $firstPoint->PorDefecto = true;
            $firstPoint->PorDefectoIntegraciones = true;
            $firstPoint->save();

            foreach($salesPoint as $point){
                if($point->IDPuntoVenta != $firstPoint->IDPuntoVenta){
                    $point->FechaBaja = (string)Carbon::now()->format('Y-m-d H:i:s');
                    $point->PorDefecto = false;
                    $point->PorDefectoIntegraciones = false;
                    $point->save();
                }
            }
        }
        //TODO: Segun la logica indica que se puede tener una limitacion de +1 SalesPoint pero no hay DOC Funcional de eso de momento
        $this->limitationRepository->inactivateSalesPoint($limitationTotal);
        
        return response(null, 200);
    }

    public function masiveInactivateConcept($delStock = 0) {
        if ($delStock != 0 && $delStock != 1) $delStock = 0;
        $this->makeConceptPack($delStock);

        return response(null, 200);

        $conceptsIds = $this->getConcepts($delStock);
        $this->InactivateConcept($conceptsIds);
    }
    
    public function inactivateCuits(){
        //Un usuario Freemium sólo permite tener activo un CUIT

        $limitationTotal = $this->limitationRepository->getLimitations()->limitations['cuits']['max'];
        $cuits = Usuario::where('IDUsuarioPadre', $this->userId)->get();
        
        foreach($cuits as $cuit){
            $cuit->Activo = 0;
            $cuit->save();
        }
        
        $this->limitationRepository->inactivateCuits($limitationTotal);
        
        return response(null, 200);
    }
    
    public function inactivateInventory(){
        
        $inventoryTotal = Inventario::on($this->country)->where('IDUsuario', $this->userId)->orderBy('FechaAlta', 'ASC')->get();
        
        if (count($inventoryTotal) > 1) {
            //Inactiva todos los puntos de venta menos el primero
            $firstInventory = $inventoryTotal->first();
            $firstInventory->Activo = 1;
            $firstInventory->PorDefectoReservas = 1;
            $firstInventory->save();
            
            foreach($inventoryTotal as $inventory){
                if($inventory->IDInventario != $firstInventory->IDInventario){
                    $inventory->Activo = 0;
                    $inventory->PorDefectoReservas = 0;
                    $inventory->save();
                }
            }
        }
        
        return response(null, 200);
    }
    
    public function defaultSalesCondition(){
        $salesCondition = SaleCondition::all();
        
        foreach($salesCondition as $sale){
            if ($sale->Nombre == 'Cuenta corriente') {
                $sale->PorDefecto = true;
            }else {
                $sale->PorDefecto = false;
                $sale->Activa = false;
            }
            $sale->save();
        }
        
        return response(null, 200);
    }

    public function masiveDeleteStocks(){
        $this->stockRepository = new ConceptsStockRepository();
        $this->deleteStocks();

        return response(null, 200);
    }

    private function getIntegrations() {
        $integrations = new IntegrationRepository($this->userId, $this->country);
        throw_if(!$integrationIds = $integrations->getIntegrations()->pluck('IDIntegracion')->toArray(), new ContabiliumException('ENTITY_NOT_FOUND'));

        $toInactivate = array_chunk($integrationIds, 50);
        foreach ($toInactivate as $inactivate) {
            $integrations->inactivateIntegration($inactivate);
        }

        return $integrationIds ?? 0;
    }

    private function deletePublications($integration) {
        $publications = new IntegrationPubConfigRepository;
        if (!$ids = $publications->getPubByIntegration($integration)->pluck('IDConfiguracionPublicacionIntegracion')->toArray())
            return 200;

        foreach ($ids as $id) {
            $publications->deletePubByIntegration($id);
        }
    }

    private function getLimitation($planId){
        return $this->limitationRepository->getLimitations()
            ?: $this->limitationRepository->createUserLimitation($planId);
    }

    /**
     * Maps and processes usage, maximum, and available values from limitations.
     * @param object $query The plan's limitations result.
     * @return array Processed limitations.
     */
    private function mapResult($query){
        $limits = [];
        $currentMonth = date('Y-m');
    
        foreach ($query->limitations as $key => $value) {
            $limits[$key] = $this->processLimit($value, $currentMonth);
        }
    
        return $limits;
    }

    /**
     * Processes an individual limitation to calculate maximum, used, and available values.
     * @param mixed $value The limitation value (array or simple value).
     * @param string $currentMonth The current month for usage calculation.
     * @return array|mixed Processed limitation values or original value if no processing is needed.
     */
    private function processLimit($value, $currentMonth){
        if (!is_array($value)) return $value;
        if (!isset($value['max'])) return $value;
    
        $max = $value['max'];
        $used = is_array($value['totals']) ? ($value['totals'][$currentMonth] ?? 0) : $value['totals'];
        $available = max(0, $max - $used);
    
        return [
            'max' => $max,
            'count' => $used,
            'available' => $available,
        ];
    }

    /**
     * Filters limitations based on provided parameters.
     * @param array $limits The limitations array to filter.
     * @param string $params Comma-separated filter parameters.
     * @return array Filtered limitations matching the parameters.
     */
    private function filterResult($limits, $params) {
        $params = explode(',',$params);
        $filter = [];
        foreach ($params as $param) {
            if (isset($limits[$param])) {
                $filter[$param] = $limits[$param];
            }
        }
        return $filter;
    }

    private function getConcepts($delStock) {
        throw_if(!Concept::count(), new ContabiliumException('ENTITY_NOT_FOUND'));
        $deleteIds = [];

        dd($this->makeConceptPack($deleteIds, $delStock));
        $max = $this->limitationRepository->getSpecificLimitation('skus')['max'];
        
        $variantId = [];
        $conceptId = [];
        $concept = [];
        if ($delStock) $stockRepository = new ConceptsStockRepository();
        foreach ($concept as $ids) {
            if ($delStock) $stockRepository->updateAllStocksByConcepts([$ids['IDConcepto']]);
            if ($ids['Estado'] != 'A') continue;

            if ($ids['IDConceptoPadre'] || in_array($ids['Tipo'], ['G','V'])){
                if (in_array($ids['Tipo'], ['G','V']) && !isset($variantId[$ids['IDConcepto']]))
                    $variantId[$ids['IDConcepto']] = [];

                if ($ids['IDConceptoPadre']) $variantId[$ids['IDConceptoPadre']][] = $ids['IDConcepto'];

            }else {
                if ($ids['Tipo'] == 'C') $deleteIds[] = $ids['IDConcepto'];
                else $conceptId[] = $ids['IDConcepto'];
            }
        }
        unset($concept);
        
        $i = 1;
        foreach ($conceptId as $id) {
            if ($i > $max) $deleteIds[] = $id;
            else $this->limitationRepository->addLimitationUsage('skus', $this->planId, 1, true);
            $i++;
        }

        if ($variantId) $deleteIds = array_merge($deleteIds, $this->deleteIdVariants($i,$variantId,$max));

        return $deleteIds;
    }

    private function deleteIdVariants($i, $variants, $max){
        $deleteIds = [];
        foreach ($variants as $parent => $child) {
            if ($i > $max) {
                $deleteIds[] = $parent;
                $deleteIds = array_merge($deleteIds, $child);
            } else{
                $this->limitationRepository->addLimitationUsage('skus', $this->planId, 1, true);
            }
            
            if ($i < $max && $child){
                foreach ($child as $ids) {
                    if ($i >= $max) $deleteIds[] = $ids;
                    else $this->limitationRepository->addLimitationUsage('skus', $this->planId, 1, true);
                    $i++;
                }
            }

            $i++;
        }
        return $deleteIds;
    }

    private function inactivateConcept($ids){
        $conceptRepository = new ConceptsRepository();
        $conceptsIds = array_chunk($ids, 50);

        foreach ($conceptsIds as $ids) {
            $conceptRepository->inactivateConceptById($ids);
        }
    }

    private function getAdditionalUser(){
        $deleteIds = [];
        $additionalUser = new UsuariosAdicionalesRepository($this->userId, $this->country);
        
        throw_if(!$additionalId = $additionalUser->getAdditionalUser()->pluck('IDUsuarioAdicional')->toArray(),
             new ContabiliumException('ENTITY_NOT_FOUD'));
        
        $max = $this->limitationRepository->getSpecificLimitation('additionalUsers')['max'];

        $i = 1;
        foreach ($additionalId as $id) {
            if ($i >= $max){
                $deleteIds[] = $id;
            } else {
                $this->limitationRepository->addLimitationUsage('additionalUsers', $this->planId, 1, true);
            }
        }

        return $deleteIds;
    }

    private function inactivateAdditionalUser($ids){
        $additionalRepository = new UsuariosAdicionalesRepository($this->userId, $this->country);
        $chunkIds = array_chunk($ids, 50);

        foreach ($chunkIds as $additionalId) {
            $additionalRepository->inactivateUser($additionalId);
        }
    }

    private function deleteStocks() {
        $concept = (new ConceptsRepository)->getConcepts(['select' => 0])
        ->orderBy('IDConcepto', 'ASC')
        ->select('IDConcepto')
        ->get()
        ->toArray();

        throw_if(!$concept, new ContabiliumException('ENTITY_NOT_FOUND'));

        $idsChunk = array_chunk($concept, 50);

        foreach ($idsChunk as $ids) {
            $this->stockRepository->updateAllStocksByConcepts($ids);
        }
    }

    private function makeConceptPack($delStock = 0){
        $concept = Concept::query();
        throw_if(!$concept->count(), new ContabiliumException('ENTITY_NOT_FOUND'));

        $this->delStock = $delStock;
        
        $this->maxLimitUsage = $this->limitationRepository->getSpecificLimitation('skus')['max'];
        $this->count = 1;
        
        $this->inactivateProducts($concept);

        //Se quitan los stocks de los productos inactivos
        $this->sanaticeStocks($concept);
        //Todos los combos se inactivan
        $this->inactivateCombos($concept);
        
        //Se declara el uso maximo de limits
        $this->maxLimitUsage = $this->limitationRepository->getSpecificLimitation('skus')['max'];
        $this->count = 1;
        
        $this->inactivateServices($concept);
        $this->inactivateProducts($concept);
    }

    private function sanaticeStocks($query){
        $start = microtime(true);

        $query->select('IDConcepto')->whereIn('Tipo', ['P', 'C'])
        ->where('Estado', 'I')
        ->where(function ($query) { $query->where('Stock', '>', 0)->orWhere('StockMinimo', '>', 0); })
        ->chunk(2090, function ($ids) {
            $this->processConceptInactivation($ids->pluck('IDConcepto')->toArray());
        });

        dd($start - microtime(true));
    }

    private function inactivateCombos($query){
        $start = microtime(true);
        
        $query->select('IDConcepto')->where([['Tipo','C'],['Estado', 'A']])->chunk(2090, function ($ids){
                $this->processConceptInactivation($ids->pluck('IDConcepto')->toArray());
            }
        );

        dd($start - microtime(true));
    }

    private function inactivateProducts($query){
        $start = microtime(true);
        
        //->where([['Tipo','P'],['Estado', 'A']])
        $query->select('IDConcepto')->whereNull('IDConceptoPadre')->chunk(8000, function ($ids){
            $idsArray = array_chunk($ids->pluck('IDConcepto')->toArray(),1000);
            foreach ($idsArray as $ids) {
                $this->processConceptCount($ids);
            }
        });

        dd($start - microtime(true));
    }

    private function inactivateServices($query){
        $start = microtime(true);
        
        $query->select('IDConcepto')->where([['Tipo','S'],['Estado', 'A']])->whereNull('IDConceptoPadre')->chunk(8000, function ($ids){
            $idsArray = array_chunk($ids->pluck('IDConcepto')->toArray(),1000);
            foreach ($idsArray as $ids) {
                $this->processConceptCount($ids);
            }
        });

        dd($start - microtime(true));
    }

    private function inactivateProductVariants($query){
        $query->select('IDConcepto')->where('Tipo', 'G')->chunk(8000, function ($ids) {
            foreach ($ids->pluck()->toArray() as $parent) {
                    $this->processVariantCount($parent);
                }
        });
    }

    private function processConceptInactivation($ids){
        (new ConceptsRepository)->inactivateConceptById($ids);
        if($this->delStock)(new ConceptsStockRepository)->updateAllStocksByConcepts($ids);

        return response('',200);
    }

    private function processConceptCount(&$ids){
        if ($this->count < $this->maxLimitUsage) {
            foreach ($ids as $key => $id) {
                if ($this->count > $this->maxLimitUsage) {
                    $this->processConceptInactivation($ids);
                    return;
                }

                $this->limitationRepository->addLimitationUsage('skus', $this->planId, 1, true);

                $this->count++;
                //unset($ids[$key]);
            }
        } else {
           $this->processConceptInactivation($ids);
        }
    }

    private function processVariantCount(&$parent){
        Concept::select('IDConcepto')->where([['IDConceptoPadre', $parent], ['Estado', 'A']])->chunk(500, function ($childs) use (&$parent) {
            foreach ($childs->pluck('IDConcepto') as $ids) {
                if ($this->count > $this->maxLimitUsage) $this->processConceptInactivation(array_merge($parent, $ids));

                if ($this->count < $this->maxLimitUsage) {
                    
                    $this->limitationRepository->addLimitationUsage('skus', $this->planId, 1, true);
                    $this->count++;
                }
            }
        });
    }
}