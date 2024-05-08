<?php

namespace App\Http\Services;

use App\Http\Services\VariantService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\HeadingRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\AttributesRepository;

class BulkImportJobService extends Service
{
    public function __construct(public VariantService $variantService,
                                public ConceptsRepository $conceptRepo,
                                public HeadingRepository $headingRepo,
                                public CurrencyRepository $currencyRepo,
                                public AttributesRepository $attributesRepo){       
    }
    
    public function create($country, $userId) {
        
        //Inicio de la bandera en redis [userId][status]
        Redis::connection($country)->hSet('job_notify', $userId, json_encode(['status' => 0]));
        
        //Leer la base de datos temporal
        $conceptsAndVariants = DB::table('temp_concept_table_' . $userId)->get();
        
        //Procesamiento del array (conceptoS con variantes)
        $concepts = [];
        $variants = [];
        
        //dd($conceptsAndVariants);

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
        
        dd($concepts, $variants);
        
        /*
         * {
                "type": "V",
                "name": "MASSI VARIANT REPLICATED - TEST 1",
                "code": "MASSI VARIANT REPLICATED - TEST 1",
                "status": "A",
                "description": "",
                "headingId": 3355,
                "barcode": "",
                "currencyId": 755,
                "internalCost": 0,
                "profitability": 0,
                "unitPrice": 0,
                "iva": 21,
                "visible": true,
                "RG5329": false,
                "observations": "MASSI VARIANT REPLICATED - TEST 1",
                "attribute": [
                    {"id": 961, "item": 4207},
                    {"id": 961, "item": 4209}
                ],
                "variant": [
                {
                    "id": 4587460,
                    "name": "MASSI VARIANT REPLICATED - RUBRO EDITADO",
                    "status": "A",
                    "code": "MASS-AMA-0109 RUBRO EDITADO",
                    "barcode": "",
                    "oemCode": null,
                    "internalCost": 0,
                    "profitability": 0,
                    "unitPrice": 5000,
                    "finalPrice": 0,
                    "iva": 21,
                    "minStock": null,
                    "description": "",
                    "observations": "",
                    "edit": true,
                    "childrenAttributes": [
                        {
                            "id": 961,
                            "item": 4207
                        }
                    ]
                },
                {
                    "id": 4587461,
                    "name": "MASSI VARIANT REPLICATED - TEST 108 AZUL",
                    "status": "A",
                    "code": "MASS-AZU-0108 EDITADO",
                    "barcode": "",
                    "oemCode": null,
                    "internalCost": 0,
                    "profitability": 0,
                    "unitPrice": 0,
                    "finalPrice": 0,
                    "iva": 21,
                    "minStock": null,
                    "description": "",
                    "observations": "",
                    "edit": false,
                    "childrenAttributes": [
                        {
                            "id": 961,
                            "item": 4209
                        }
                    ]
                }
                ]
            }
         */

        //Ejecucion de los metodos de guardado/edicion
        //$status[] = $this->variantService->store($payload, 1);
        $status[] = $this->variantService->update($payload, $id, $job);

        //Final de la bandera redis [userId][status]
        Redis::connection($country)->hSet('job_notify', $userId, json_encode(['status' => 1]));

        return $status;
    }
    
}