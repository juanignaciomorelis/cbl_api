<?php

namespace App\Traits;

trait BulkImportTrait
{
    protected $csv;

    public function makeVariant($csv){
        $this->csv = $csv;

        $concepts[] = $this->makeConcept();
        dd($concepts);

        //Separar por Variantes
        $parent = [];
        $variant = [];
        $newConcept = [];

        foreach ($concepts as $concept){
            dd($concept);
            if ($concept['Tipo'] == 'V' || $concept['Tipo'] == 'G') {
                $newConcept = $this->map($concept);
            }
        }

        /*
        foreach($concepts as $concept){
            if($concept['SKU padre'] == $concept['SKU variante']) $parent['SKU padre'] = $concept;
            if ($concept['SKU padre'] != $concept['SKU variante']) $variant['SKU padre'] = $concept;
            
            if (isset($parent['SKU padre']) && isset($variant['SKU padre'])) 
                $concepts = array_merge($parent['SKU padre'], ['variant' => $variant['SKU padre']]);
        }
        */
        return $concepts;
    }

    protected function makeConcept(){
        $header = $this->csv[0];        
        unset($this->csv[0]);
  
        //Crear Concepto
        $concepts = [];
        foreach ($this->csv as $row){
            $concept = [];
            foreach ($header as $index => $column){
                $concept[$column] = $row[$index];
            }
            $concepts[] = $concept;
        }

        return $concept;
    }

    protected function parentMap($concept){
        foreach(config('bulkimport.variant.map.parent') as $key => $value){
            if($concept[$key] !== null){
                $newMap[$value] = $concept[$key];
                dd($newMap);
            }
        }
    }

}