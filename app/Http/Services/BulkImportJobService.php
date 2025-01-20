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
use App\Repositories\Mssql\PersonaRepository;
use App\Models\Rate;
use App\Models\JobUserLog;
use Illuminate\Support\Facades\Schema;
use \App\Traits\CountConceptLog;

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
                                public SalesPlanRepository $salesRepo,
                                public PersonaRepository $personaRepo){
    }
    
    use CountConceptLog;
    
    public function create($userId, $country, $email) {
        
        if(Schema::connection($country)->hasTable('temp_concept_table_' . $userId)) {

            $initialTime = date('Y-m-d H:i:s');
            
            echo '['. $initialTime .'] INICIO del proceso del job para el usuario: ' . $userId . ' pais: ' . $country . "\n"; //supervisor log

            //Conexion a Redis
            $redis = Redis::connection($country);

            //Lee la tabla temporal
            $conceptsDB = DB::connection($country)->table('temp_concept_table_' . $userId)->whereNull('Errores')->get();

            //Procesamiento del array (conceptos unicos o con variantes)
            $this->createConcepts($conceptsDB, $country);

            //Ejecucion de los metodos de guardado/edicion
            $this->processConcepts();

            //Guardado del log en Mongo
            if(!empty($this->result[0])) JobUserLog::create(['user' => $userId, 'country' => $country, 'email' => $email, 'log' => $this->result]);

            //Elminia la tabla temporal
            Schema::connection($country)->dropIfExists('temp_concept_table_' . $userId);

            //Final de la bandera en redis [country][userId]
            $redis->del('job_notify_' . $country . '_' . $userId);
            
            $finishTime = date('Y-m-d H:i:s');
            
            //Guarda log para el backoffice
            $this->createMassiveProcessLog($userId, $country, $this->result, $initialTime, $finishTime);
            
            echo '['. $finishTime .'] FINAL del proceso del job para el usuario: ' . $userId . ' pais: ' . $country . "\n"; //supervisor log

        }

    }
    
    private function createConcepts($conceptsDB, $country) {

        foreach($conceptsDB as $concept) {
            $conceptId = $this->conceptRepo->getConceptBySku($concept->Codigo) ?? null;
            
            $concept->IDRubro = $this->headingRepo->getHeadingByName($concept->Rubro)->IDRubro ?? null;
            if($concept->SubRubro && $concept->IDRubro)
                $concept->IDSubRubro = $this->headingRepo->getSubHeadingByName($concept->SubRubro, $concept->IDRubro)->IDRubro ?? null;
            
            $concept->IDMoneda = $this->currencyRepo->getCurrencyByCode(strtoupper($concept->Moneda))->IDMoneda ?? null;
            if($concept->Tipo == 'P') $concept->stock = [];

            if($concept->PlanDeCuentaVentas)
                $concept->IDPlanDeCuentaVentas = $this->salesRepo->getSalesPlanByCode($concept->PlanDeCuentaVentas)->IDPlanDeCuenta ?? null;
            else
                $concept->IDPlanDeCuentaVentas = null;

            if($concept->PlanDeCuentaCompras)
                $concept->IDPlanDeCuentaCompras = $this->salesRepo->getSalesPlanByCode($concept->PlanDeCuentaCompras)->IDPlanDeCuenta ?? null;
            else
                $concept->IDPlanDeCuentaCompras = null;

            if($concept->PlanDeCuentaMercaderia)
                $concept->IDPlanDeCuentaMercaderia = $this->salesRepo->getSalesPlanByCode($concept->PlanDeCuentaMercaderia)->IDPlanDeCuenta ?? null;
            else
                $concept->IDPlanDeCuentaMercaderia = null;

            if ($concept->CodigoProveedor && $country == 'ar')
                $concept->IDPersona = $this->personaRepo->getByCode($concept->CodigoProveedor)->IDPersona ?? null;
            else
                $concept->IDPersona = null;
            
            if ($concept->IvaDetalle) {
                $concept->IDTasaIva = Rate::where('IvaDetalle', $concept->IvaDetalle)->first()->IDTasaIva;
            } else {
                $concept->IDTasaIva = $concept->IvaDetalle;
            }

            $concept->Visible = true;

            unset($concept->Errores);
            unset($concept->IDBulkImport);
            unset($concept->IDUsuario);
            unset($concept->CodigoVariante);
            unset($concept->NombreVariante);
            unset($concept->Rubro);
            unset($concept->SubRubro);
            unset($concept->Moneda);
            unset($concept->PlanDeCuentaVentas);
            unset($concept->PlanDeCuentaCompras);
            unset($concept->PlanDeCuentaMercaderia);
            if($country == 'ar') unset($concept->CodigoProveedor);
            unset($concept->Atributo1);
            unset($concept->ItemAtributo1);
            unset($concept->Atributo2);
            unset($concept->ItemAtributo2);
            unset($concept->IvaDetalle);

            if($conceptId){
                $concept->id = $conceptId->IDConcepto;

                $conceptDb = $this->conceptRepo->getConceptById($concept->id);

                //Si un parametro es null busca su valor anterior en la DB
                foreach($concept as $key => $param) {
                    if ($key != 'IDTasaIva' && is_null($param)) $concept->$key = $conceptDb->$key;
                    if ($key == 'IDTasaIva' && is_null($param))
                        //Si IDTasaIva viene null pero el Iva no se modifico, mantiene el valor de IDTasaIva de la DB
                        $concept->$key = ($conceptDb->IDTasaIva && $conceptDb->Iva == (float)$concept->Iva) ? $conceptDb->$key : $param;
                }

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
        
        if ($this->conceptsCreate) {
            foreach($this->conceptsCreate as $concept) {
                if($concept->Tipo == 'P')
                    $this->result[] = [(object)['sku' => $concept->Codigo] , $this->productService->store((array)$concept, false, true)];
                else
                    $this->result[] = [(object)['sku' => $concept->Codigo] , $this->serviceConceptService->store((array)$concept, false, true)];
            }
        }
        
        if ($this->conceptsUpdate) {
            foreach($this->conceptsUpdate as $concept) {
                $conceptId = $concept->id;
                unset($concept->id);

                if($concept->Tipo == 'P')
                    $this->result[] = [(object)['sku' => $concept->Codigo] ,$this->productService->update((array)$concept, $conceptId, false, true)];
                else
                    $this->result[] = [(object)['sku' => $concept->Codigo] ,$this->serviceConceptService->update((array)$concept, $conceptId, false, true)];
            }
        }
    }
    
    private function createMassiveProcessLog($userId, $country, $result, $initialTime, $finishTime){
        
        $countLog = $this->countLog($result);
            
        $massiveProcess = [
            'IDUsuario' => $userId,
            'Proceso' => config('bulkimport.massiveProcess.name'),
            'Inicio' => $initialTime,
            'Fin' => $finishTime,
            'Detalle' => 'Cant: '.$countLog['success'].'/'.$countLog['of']
        ];
          
        DB::connection($country)->table(config('bulkimport.massiveProcess.table'))->insert($massiveProcess);

    }
    
}