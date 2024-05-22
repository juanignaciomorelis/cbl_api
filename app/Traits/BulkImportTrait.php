<?php

namespace App\Traits;
use App\Http\Helper\BulkImportHelper;
use App\Providers\Addons\Facades\JWTAuth;

trait BulkImportTrait
{
    protected function makeConcept($csv){
        $start = microtime(true);
        $helper = new BulkImportHelper;
        $header = $csv[0];        
        unset($csv[0]);

        $concepts = [];
        $numberColumn = 0;
        foreach ($csv as $row){
            $concept = [];
            $concept['IDUsuario'] = JWTAuth::id();

            foreach ($header as $index => $column){
                $column = trim($column);

                //Mapeo
                if (config("bulkimport.concept.map.$column")) $newColumn = config("bulkimport.concept.map.$column");

                if($column == 'RG 5329-2023')$row[$index] = $helper->booleanTraslate($row[$index]);

                if(strpos($column,'SKU'))mb_strtoupper($row[$index], 'UTF-8');

                $concept[$newColumn ?? $column] = (string)$row[$index];
                unset($row[$index]);
            }
            
            unset($csv);
            $numberColumn++;
            $concepts[$numberColumn] = $concept;
        }
        var_dump(['MakeConcept' => microtime(true) - $start, 'hora' => date('H:i:s')]);
        return $concepts;
    }
}