<?php

namespace App\Traits;

trait BulkImportTrait
{
    protected $csv;
    protected string $type;

    public function makeVariant($csv){
        $this->csv = $csv;

        $concepts = $this->makeConcept();

        $parent = [];
        $variant = [];
        foreach ($concepts as $concept){
            if($concept['Tipo'] == 'V' || $concept['Tipo'] == 'G'){
                $this->type = 'parent';
                $parent[$concept['SKU padre']] = $this->map($concept);
            } 

            if($concept['Tipo'] == 'P' || $concept['Tipo'] == 'S'){
                $this->type = 'children';
                $variant[$concept['SKU padre']] = $this->map($concept);
                $variant[$concept['SKU padre']] = $this->mergeAttribute($variant[$concept['SKU padre']]);
            }

            if (isset($parent[$concept['SKU padre']]) && isset($variant[$concept['SKU padre']])) 
                $concepts = array_merge($parent[$concept['SKU padre']], ['variant' => $variant[$concept['SKU padre']]]);
        }
        return $concepts;
    }


    protected function makeConcept(){
        $header = $this->csv[0];        
        unset($this->csv[0]);
  
        $concepts = [];
        foreach ($this->csv as $row){
            $concept = [];
            foreach ($header as $index => $column){
                $concept[$column] = $row[$index];
            }
            $concepts[] = $concept;
        }

        return $concepts;
    }


    protected function map($concept){
        foreach(config('bulkimport.variant.map.'.$this->type) as $key => $value){
            if($concept[$key] !== null){
                $newMap[$value] = $concept[$key];
            }
        }

        return $newMap;
    }

    protected function mergeAttribute($variant){
        $attribute = [];

        if($variant['attribute1']) {
            $attribute[] = $this->mapAttribute([$variant['attribute1'], $variant['itemAttribute1']]);
            unset($variant['attribute1'],$variant['itemAttribute1']);
        }

        if($variant['attribute2']) {
            $attribute[] = $this->mapAttribute([$variant['attribute2'], $variant['itemAttribute2']]);
            unset($variant['attribute2'],$variant['itemAttribute2']);
        }
        
        return array_merge($variant, ['childrenAttributes' => $attribute]);        
    }

    
    protected function mapAttribute($attribute){
        return [
            'name' => $attribute[0],
            'item' => $attribute[1],
        ];
    }
}