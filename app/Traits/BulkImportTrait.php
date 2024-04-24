<?php

namespace App\Traits;
use App\Http\Helper\BulkImportHelper;

trait BulkImportTrait
{
    protected string $type;

    public function makeVariant($concepts){
        $parent = [];
        $variant = [];
        foreach ($concepts as $concept){
            if($concept['Tipo'] == 'V' || $concept['Tipo'] == 'G'){
                $this->type = 'parent';
                $parent[$concept['Cod SKU agrupador']] = $this->map($concept);
            } 

            if($concept['Tipo'] == 'P' || $concept['Tipo'] == 'S'){
                $this->type = 'children';
                $variant[$concept['Cod SKU agrupador']] = $this->map($concept);
                $variant[$concept['Cod SKU agrupador']] = $this->mergeAttribute($variant[$concept['Cod SKU agrupador']]);
            }

            if (isset($parent[$concept['Cod SKU agrupador']]) && isset($variant[$concept['Cod SKU agrupador']])) 
                $concepts = array_merge($parent[$concept['Cod SKU agrupador']], ['variant' => $variant[$concept['Cod SKU agrupador']]]);
        }
        return $concepts;
    }


    protected function makeConcept($csv){
        $helper = new BulkImportHelper;
        $header = $csv[0];        
        unset($csv[0]);

        $concepts = [];
        foreach ($csv as $row){
            $concept = [];
            foreach ($header as $index => $column){
                if($column == 'alcanzado rg')$row[$index] = $helper->booleanTraslate($row[$index]);
                if(strpos($column,'SKU'))mb_strtoupper($row[$index], 'UTF-8');
                $concept[trim($column)] = (string)$row[$index];
                unset($row[$index]);
            }
            unset($csv);
            $concepts[] = $concept;
        }
        return $concepts;
    }


    private function map($concept){
        foreach(config('bulkimport.variant.map.'.$this->type) as $key => $value){
            if(isset($concept[$key])){
                $newMap[$value] = $concept[$key] ?? null;
            }
        }

        return $newMap;
    }

    private function mergeAttribute($variant){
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

    
    private function mapAttribute($attribute){
        return [
            'name' => mb_strtoupper($attribute[0], 'UTF-8'),
            'item' => mb_strtoupper($attribute[1], 'UTF-8'),
        ];
    }
}