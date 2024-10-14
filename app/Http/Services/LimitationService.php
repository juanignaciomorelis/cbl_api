<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\IntegrationPubConfigRepository;
use App\Repositories\Mssql\IntegrationRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\UsuariosAdicionalesRepository;
use App\Models\Receipt;
use App\Models\SalePoint;
use App\Models\Usuario;
use App\Models\Inventario;
use App\Repositories\Mssql\ConceptsStockRepository;
use Carbon\Carbon;

class LimitationService
{
    private int $userId;
    private string $country;
    private int $planId;
    private $limitationRepository;

    public function __construct($userId, $country, $planId) {
        $this->userId = $userId;
        $this->country = $country;
        $this->planId = $planId;
        $this->limitationRepository = new LimitationsMongoRepository($userId);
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
        $receiptsCount = Receipt::count();
        $this->limitationRepository->addLimitationUsage('invoice', $planId, $receiptsCount, true);

        return ['count' => ['receipt' => $receiptsCount]];
    }

    public function addLimitationUsage($info, int $planId){
        $this->limitationRepository->addLimitationUsage($info['limitation'], $planId, ($info['usage'] ?? 1));
        return response(null, 200);
    }

    public function subtractLimitationUsage($info, int $planId) {
        $this->limitationRepository->subtractLimitationUsage($info['limitation'], $planId, ($info['usage'] ?? 1));
        return response(null, 200);
    }
    
    public function changePlanLimitations($planId){
        return $this->limitationRepository->changePlanAccessLimitation($planId);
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
        //Un usuario Freemium sólo permite tener activo un punto de venta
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

            if (count($salesPoint) > $limitationTotal) {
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
        }

        $this->limitationRepository->inactivateSalesPoint($limitationTotal);
        
        return response(null, 200);
    }

    public function masiveInactivateConcept() {
        $conceptsIds = $this->getConcepts();
        $this->InactivateConcept($conceptsIds);
        return response(null, 200);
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

    private function getIntegrations() {
        $integrations = new IntegrationRepository($this->userId, $this->country);
        throw_if(!$integrationIds = $integrations->getIntegrations()->pluck('IDIntegracion')->toArray(), new ContabiliumException('ENTITY_NOT_FOUND'));

        $max = $this->limitationRepository->getSpecificLimitation('integrations')['max'];

        $i = 1;
        $deleteIds = [];
        foreach ($integrationIds as $integration) {
            if ($i > $max){
                unset($integrationIds[($i-1)]);
                $deleteIds[] = $integration;
            } else {
                $this->limitationRepository->addLimitationUsage('integrations', $this->planId, 1,true);
            }
                
            $i++;
        }

        $integrations->inactivateIntegration($deleteIds);

        return $integrationIds ?? 0;
    }

    private function deletePublications($integration) {
        $publications = new IntegrationPubConfigRepository;
        if (!$ids = $publications->getPubByIntegration($integration)->pluck('IDConfiguracionPublicacionIntegracion')->toArray())
            return 200;

        $max = $this->limitationRepository->getSpecificLimitation('publications')['max'];

        $i = 1;
        foreach ($ids as $publication) {
            if ($i > $max) $publications->deletePubByIntegration($publication);
            else $this->limitationRepository->addLimitationUsage('publications', $this->planId, 1, true);
            $i++;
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

    private function getConcepts() {
        $deleteIds = [];
        $concept = (new ConceptsRepository)->getConcepts(['status' => 'A', 'type' => 'P,S', 'select' => 0])
            ->orderBy('IDConcepto', 'DESC')
            ->select('IDConcepto','IDConceptoPadre')
            ->get()
            ->toArray();

        throw_if(!$concept, new ContabiliumException('ENTITY_NOT_FOUND'));

        $max = $this->limitationRepository->getSpecificLimitation('skus')['max'];
        
        $variantId = [];
        $conceptId = [];
        foreach ($concept as $ids) {
            if ($ids['IDConceptoPadre']) $variantId[$ids['IDConceptoPadre']][] = $ids['IDConcepto'];
            else $conceptId[] = $ids['IDConcepto'];
        }
        
        $i = 1;
        if ($variantId) $deleteIds = $this->deleteIdVariants($i,$variantId,$max);
           

        foreach ($conceptId as $id) {
            if ($i > $max) $deleteIds[] = $id;
            else $this->limitationRepository->addLimitationUsage('skus', $this->planId,true);
            $i++;
        }

        return $deleteIds;
    }

    private function deleteIdVariants(&$i, $variants, $max){
        $deleteIds = [];
        foreach ($variants as $parent => $child) {
            if ($i > $max) {
                $deleteIds[] = $parent;
                $deleteIds = array_merge($deleteIds, $child);
            } else{
                $this->limitationRepository->addLimitationUsage('skus', $this->planId, 1, true);
            }
            
            if ($i < $max){
                foreach ($child as $ids) {
                    if ($i > $max) $deleteIds[] = $ids;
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
        $stockRepository = new ConceptsStockRepository();
        $conceptsIds = array_chunk($ids, 50);

        //Esto es una actualizacion de los conceptos sin tener en cuenta nada
        //¿Que es lo que pasaria con los combos, las variantes, los precios historicos, kardex,etc?
        //Revisar el update de UpdateService
        foreach ($conceptsIds as $ids) {
            $conceptRepository->inactivateConceptById($ids);
            $stockRepository->updateAllStocksByConcepts($ids);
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
            if ($i > $max){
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
}