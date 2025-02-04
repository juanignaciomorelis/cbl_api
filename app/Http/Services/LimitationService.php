<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\UsuariosAdicionalesRepository;
use App\Repositories\Mssql\ConceptsStockRepository;
use App\Models\Receipt;
use App\Models\SalePoint;
use App\Models\Usuario;
use App\Models\Inventario;
use App\Models\SaleCondition;
use App\Models\Compras;
use App\Models\Integration;
use App\Models\IntegrationPubConfig;
use App\Models\Concept;
use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LimitationService
{
    private int $userId;
    private string $country;
    private int $planId;
    private $limitationRepository;
    private $stockRepository;
    
    //Logica de contadores
    private int $maxUsage;
    private int $count;

    //Borrar stock
    private bool $delStock;

    //Uso directo de SQL
    private $db;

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
        
        //Primera parte, inactivar integraciones
        $this->inactivateIntegrations();

        //Segunda parte, inactibar publicaciones
        $this->inactivatePublications();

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

    public function masiveInactivateConcept($delStock = 0){
        $concept = Concept::query();
        exit;
        throw_if(!$count = $concept->count(), new ContabiliumException('CONCEPT_NOT_FOUND'));
        
        $this->maxUsage = $this->limitationRepository->getSpecificLimitation('skus')['max'];
        
        //throw_if(($count <= $this->maxUsage), new ContabiliumException('LIMITATIONS_USAGE_NOT_EXCEEDED'));
        unset($count);

        $this->delStock = $delStock;
        $this->db = DB::connection($this->country);

        $this->db->beginTransaction();

        try {
            //Se quitan los stocks de los productos inactivos
            $this->sanaticeStocks(clone $concept);

            //Todos los combos se inactivan
            $this->inactivateCombos(clone $concept);

            //Se inicia el contador
            $this->count = 0;
            $this->inactivateProductsAndService(clone $concept);

            $this->db->commit();
        } catch (\Exception $e) {
            // Si ocurre un error, revierte la transacción
            $this->db->rollBack();
            throw $e;
        }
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
    
    
    private function inactivateIntegrations() : void {

        $this->maxUsage = ($this->limitationRepository->getSpecificLimitation('integrations')['max']);
        $query = Integration::query();
        
        throw_if(!$count = ($query->whereNull('FechaEliminacion')->count()), new ContabiliumException('ENTITY_NOT_FOUND'));
        if ($count > $this->maxUsage){
            $i = 1;

            //Se traen todas las integraciones y se iteran
            $query->whereNull('FechaEliminacion')->orderBy('IDIntegracion', 'asc')->each(function ($integration) use (&$i) {
                //Cuando supera la cantidad de integraciones maximas se borra la integracion
                if ($i > $this->maxUsage) {
                    //Se verifica que la integracion tenga publicaciones y se borran de a 1000
                    if (IntegrationPubConfig::where('IDIntegracion',$integration->IDIntegracion)->count())
                        while (DB::connection($this->country)->delete("DELETE TOP (1000) FROM ConfiguracionPublicacionIntegracion WHERE IDUsuario =". $this->userId ." AND IDIntegracion = ?", [$integration->IDIntegracion]));
                    
                    $integration->update(['FechaEliminacion' => Carbon::now()]);
                } else {
                    $this->limitationRepository->addLimitationUsage('integrations', $this->planId);
                }
                
                $i++;
            });
        }
    }


    private function inactivatePublications() : void {

        $this->maxUsage = ($this->limitationRepository->getSpecificLimitation('publications')['max']);
        $query = IntegrationPubConfig::query();

        throw_if(!$count = ($query->count()), new ContabiliumException('ENTITY_NOT_FOUND'));

        if ($count > $this->maxUsage){
            $i = 1;

            //Se traen todas las publicaciones y se dividen en chunks de 2000
            $query->select('IDConfiguracionPublicacionIntegracion')->orderBy('IDIntegracion', 'asc')->chunkById(2000, function ($pubs) use (&$i){
                //Si aun no se han procesado las publicaciones permitidas las saltamos y eliminamos las excedentes, caso contrario solo borramos las exedentes
                if ($i < $this->maxUsage){
                    IntegrationPubConfig::whereIn('IDConfiguracionPublicacionIntegracion' ,$pubs->slice($this->maxUsage)->pluck('IDConfiguracionPublicacionIntegracion'))->delete();
                    
                    $this->limitationRepository->addLimitationUsage('publications', $this->planId, $this->maxUsage);
                    $i = $this->maxUsage;
                } else {
                    IntegrationPubConfig::whereIn('IDConfiguracionPublicacionIntegracion' ,$pubs->pluck('IDConfiguracionPublicacionIntegracion'))->delete();
                }
            });
        }
    }

    //Actualmente borra todos los combos
    private function inactivateCombos($query){
        $start = microtime(true);

        $query->select('IDConcepto')->where([['Tipo','C'],['Estado', 'A']])->chunk(2090, function ($ids){
                $this->processConceptInactivation($ids->pluck('IDConcepto')->toArray());
            }
        );

        var_dump('inactivateCombos', ($start - microtime(true)));
    }


    //Prueba con 89752, los borra pero tira 504 igual a resolver.
    private function inactivateProductsAndService($query){
        set_time_limit(0);

        $start = microtime(true);
        
        //->where('Conceptos.Estado','A') Cuando pongo el activo solo cuenta la mitad a resolver
        $query->select(['Conceptos.IDConcepto'])
        ->whereIn('Conceptos.Tipo', ['P', 'S'])
        ->whereNull('Conceptos.IDConceptoPadre')
        ->with(['publications:IDConfiguracionPublicacionIntegracion,IDConcepto']);

        //Primero se procesan aquellos que tengan comprobantes
        $query->clone()->whereHas('vouchersDetail', fn ($q) => $q->select('ComprobantesDetalle.IDDetalle'))->chunk(2000, function ($concepts) {
            $this->processConcept($concepts);
            gc_collect_cycles();
        });


        //Segundo se procesan los que no tiene comprobantes
        $query->whereDoesntHave('vouchersDetail', fn ($query) => $query->select('ComprobantesDetalle.IDDetalle'))->chunk(2000, function ($concepts) {
            $this->processConcept($concepts);
            gc_collect_cycles();
        });

        var_dump('inactivateP&A', ($start - microtime(true)));
    }


    /**
     * Processes a batch of concepts, respecting the user's maximum usage limit.
     * If the user hasn't reached the limit, it processes up to the allowed number
     * of concepts from the batch and updates the usage counter. If the limit has 
     * already been reached, it processes the concepts in blocks of 1000, performing
     * inactivation and desynchronization of publications as needed.
     *
     * @param \Illuminate\Support\Collection $concepts Batch of concepts to process.
     */
    private function processConcept($concepts): void {
        if ($this->count < $this->maxUsage) {
            $usage = min($concepts->count(), $this->maxUsage - $this->count);
            $this->limitationRepository->addLimitationUsage('skus', $this->planId, $usage, true);
            $this->count += $usage;
            
            if ($this->count >= $this->maxUsage) $concepts->slice($usage);
            unset($usage);
        }
        
        if ($this->count >= $this->maxUsage) {
            $this->processConceptInactivation($concepts->pluck('IDConcepto'));

            $pubs = $concepts->pluck('publications')->flatten()->filter()->pluck('IDConfiguracionPublicacionIntegracion');
            if ($pubs->isNotEmpty()) {
                $this->processPubsDesynchronize($pubs);
            }
        }
    }

    private function processConceptInactivation($ids) : void {
        $this->db->table('Conceptos')->whereIn('IDConcepto', $ids)
                        ->where([['IDUsuario', $this->userId],['Estado', 'A']])
                        ->update([
                            'Estado' => 'I',
                            'Stock' => DB::raw("CASE WHEN Stock > 0 THEN 0 ELSE Stock END"),
                            'StockMinimo' => DB::raw("CASE WHEN StockMinimo IS NOT NULL THEN NULL ELSE StockMinimo END"),
                        ]);

        if ($this->delStock) $this->updateStock($ids);
    }

    private function processPubsDesynchronize($ids) : void {
        $this->db->table('ConfiguracionPublicacionIntegracion')->whereIn('IDConfiguracionPublicacionIntegracion', $ids)
            ->update([
                'ActualizaStock' => 0,
                'NuevoPrecio' =>0
            ]);
    }

    private function sanaticeStocks($query) : void {
        $start = microtime(true);

        $query->select('IDConcepto')->whereIn('Tipo', ['P', 'C'])
        ->where('Estado', 'I')
        ->where(function ($query) { $query->where('Stock', '>', 0)->orWhere('StockMinimo', '>', 0); })
        ->chunk(2090,
            fn ($ids) => $this->updateStock($ids->pluck('IDConcepto')->toArray())
        );

        var_dump('SanaticeStock', ($start - microtime(true)));
    }

    private function updateStock($ids): void {
        $this->db->table('StockConceptos')->whereIn('IDConcepto', $ids)
            ->update([
                'Stock' => DB::raw("CASE WHEN Stock > 0 THEN 0 ELSE Stock END"),
                'StockMinimo' => DB::raw("CASE WHEN StockMinimo > 0 THEN NULL ELSE StockMinimo END"),
                'Reserva' => DB::raw("CASE WHEN Reserva > 0 THEN 0 ELSE Reserva END"),
            ]);
    }

}