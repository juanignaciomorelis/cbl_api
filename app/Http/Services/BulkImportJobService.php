<?php

namespace App\Http\Services;

use App\Http\Services\ProductService;
use App\Http\Services\ServiceConceptService;
use App\Http\Services\VariantService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\HeadingRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\SalesPlanRepository;

class BulkImportJobService extends Service
{
    private $conceptsCreate;
    private $conceptsUpdate;
    private $result;
    
    public function __construct(public ProductService $productService,
                                public ServiceConceptService $serviceConceptService,
                                public VariantService $variantService,
                                public ConceptsRepository $conceptRepo,
                                public HeadingRepository $headingRepo,
                                public CurrencyRepository $currencyRepo,
                                public AttributesRepository $attributesRepo,
                                public SalesPlanRepository $salesRepo){
    }
    
    public function create($country, $userId) {
        
        //Inicio de la bandera en redis [userId][status]
        Redis::connection($country)->hSet('job_notify', $userId, json_encode(['status' => 0]));
        
        //Leer la base de datos temporal
        $conceptsDB = DB::table('temp_concept_table_' . $userId)->get();
        
        //Procesamiento del array (conceptos con variantes)
        $this->createConcepts($conceptsDB);

        //Ejecucion de los metodos de guardado/edicion
        $this->processConcepts();

        //Final de la bandera en redis [userId][status]
        Redis::connection($country)->hSet('job_notify', $userId, json_encode(['status' => 1]));

        return $this->result;
    }
    
    private function createConcepts($conceptsDB) {

        foreach($conceptsDB as $concept) {
            $conceptId = $this->conceptRepo->getConceptBySku($concept->CodigoPadre)->IDConcepto;
            $concept->Rubro = $this->headingRepo->getHeadingByName($concept->Rubro)->IDRubro;
            if($concept->SubRubro) $this->headingRepo->getHeadingByName($concept->SubRubro)->IDRubro;
            $concept->Moneda = $this->currencyRepo->getCurrencyByCode(strtoupper($concept->Moneda))->IDMoneda;
            if($concept->PlanDeCuentaVentas) $this->salesRepo->getSalesPlanByName($concept->PlanDeCuentaVentas)->IDPlanDeCuenta;
            if($concept->PlanDeCuentaCompras) $this->salesRepo->getSalesPlanByName($concept->PlanDeCuentaCompras)->IDPlanDeCuenta;
            if($concept->PlanDeCuentaMercaderia) $this->salesRepo->getSalesPlanByName($concept->PlanDeCuentaMercaderia)->IDPlanDeCuenta;
            
            if($conceptId){
                $concept->id = $conceptId;
                $this->conceptsUpdate[] = $concept;
            } else {
                $this->conceptsCreate[] = $concept;
            }
        }

    }
    
    private function createVariants($conceptsDB) {
        
        $concepts = [];
        $variants = [];

        foreach ($conceptsAndVariants as $key => $concept) {

            $cKey = 0;
            $concept->Estado = 'A';
            $concept->Visible = true;

            if(!$concept->NombreVariante) { //Concepto padre
                $concept->id = $this->conceptRepo->getConceptBySku($concept->CodigoPadre)->IDConcepto;
                $concept->Tipo = ($concept->Tipo == 'P') ? 'V':'G';
                $concept->Rubro = $this->headingRepo->getHeadingByName($concept->Rubro)->IDRubro;
                if($concept->SubRubro) $this->headingRepo->getHeadingByName($concept->SubRubro)->IDRubro;
                $concept->Moneda = $this->currencyRepo->getCurrencyByCode(strtoupper($concept->Moneda))->IDMoneda;
                $concepts[$key] = $concept;
                $cKey = $key;
            } else { // Variantes
                $concept->edit = ($this->conceptRepo->getConceptBySku($concept->Codigo)) ? true:false;
                $concept->Rubro = $this->headingRepo->getHeadingByName($concept->Rubro)->IDRubro;
                if($concept->SubRubro) $this->headingRepo->getHeadingByName($concept->SubRubro)->IDRubro;
                $attribute1 = $this->attributesRepo->getByName($concept->Atributo1);
                $concept->Atributo1 = $attribute1->IDAtributo;
                $concept->ItemAtributo1 = $this->attributesRepo->getItemAttribute($attribute1->IDAtributo, $concept->ItemAtributo1)->IDItemsAtributos;
                if ($concept->Atributo2) { //!is_null($concept->Atributo2
                    $attribute2 = $this->attributesRepo->getByName($concept->Atributo2);
                    $concept->Atributo2 = $attribute2->IDAtributo;
                    $concept->ItemAtributo2 = $this->attributesRepo->getItemAttribute($attribute2->IDAtributo, $concept->ItemAtributo2)->IDItemsAtributos;
                }
                $variants[$cKey][$key] = $concept;
            }

        }

    }
    
    private function processConcepts() {
        
        foreach($this->conceptsCreate as $concept) {
            if($concept->Tipo == 'P') 
                $this->result[] = $this->productService->store($concept, false, true);
            else 
                $this->result[] = $this->serviceConceptService->store($concept, false, true);
        }
        
        foreach($this->conceptsUpdate as $concept) {
            if($concept->Tipo == 'P') 
                $this->result[] = $this->productService->update($payload, $concept->id, false, true);
            else 
                $this->result[] = $this->serviceConceptService->update($payload, $concept->id, false, true);
        }
        
    }
    
}