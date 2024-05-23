<?php

namespace App\Traits;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\BulkImportHelper;
use App\Providers\Addons\Facades\JWTAuth;

use function PHPUnit\Framework\returnSelf;

trait BulkImportTrait
{
    private int $id;
    private string $country;

    public function __construct() {
        $this->id = JWTAuth::id();
        $this->country = JWTAuth::country();
    }


    protected function csv($file){
        return $this->makeConcept(array_map('str_getcsv', file($file)));        
    }

    protected function makeConcept($csv){
        $errors = [];
        //Cantidad maxima
        if (count($csv)-1 > config('bulkimport.concept.max')) $errors = [...$errors, 'BULK_IMPORT_MAX_ERROR'];
        
        //Columnas
        $columns = ($this->country != 'ar' ? (config('bulkimport.concept.columns')-1) : config('bulkimport.concept.columns'));
        if(count($csv[0]) != $columns) $errors = [...$errors, 'BULK_IMPORT_CSV_DISTINC'];

        if (count($errors) > 0) throw new ContabiliumException($errors);
        
        $helper = new BulkImportHelper;
        $header = $csv[0];
        unset($csv[0]);

        $concepts = [];
        $numberColumn = 0;
        foreach ($csv as $row){
            $concept = [];
            $concept['IDUsuario'] = $this->id;

            foreach ($header as $index => $column){
                $column = trim($column);
                //Mapeo
                if (config("bulkimport.concept.map.$column")) $newColumn = config("bulkimport.concept.map.$column");
                    else continue;

                //Campos obligatorios
                if ($newColumn == 'Nombre'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 500) $errors = [...$errors, 'Nombre muy largo'];
                    }else {
                        $errors = [...$errors, 'Nombre obligatorio'];
                    }
                }
                
                if ($newColumn == 'Codigo'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 50) $errors = [...$errors, 'sku muy largo'];
                            else $row[$index] = mb_strtoupper($row[$index], 'UTF-8');
                    }else {
                        $errors = [...$errors, 'Codigo obligatorio'];
                    }
                } 

                if($newColumn == 'AplicaRG5329'){
                    $row[$index] = $helper->booleanTraslate($row[$index]);
                }

                if($newColumn == 'Tipo'){
                    if(!empty($row[$index])){
                        if(!in_array($row[$index], ['P','S'])) $errors = [...$errors, 'Tipo incorrecto']; 
                    }else {
                        $errors = [...$errors, 'Tipo obligatorio'];
                    }
                }

                if($newColumn == 'Estado'){
                    if(!empty($row[$index])){
                        if(!in_array($row[$index], ['A','I'])) $errors = [...$errors, 'Estado incorrecto']; 
                    }else {
                        $errors = [...$errors, 'Estado obligatorio'];
                    }
                }

                
                if($newColumn == 'Moneda'){
                    if(!empty($row[$index])){
                        if(!in_array($row[$index], config('bulkimport.currency.'.$this->country))) $errors = [...$errors, 'Moneda incorrecto'];
                    }else {
                        $errors = [...$errors, 'Moneda obligatorio'];
                    }
                }

                if($newColumn == 'Rubro'){
                    if(!empty($row[$index])){
                        //revisar
                    }else {
                        $errors = [...$errors, 'Rubro obligatorio'];
                    }
                }

                if($newColumn == 'Iva'){
                    if(isset($row[$index])){
                        if(!in_array($row[$index], config('iva.'.$this->country))) $errors = [...$errors, 'Iva incorrecto'];
                    }else {
                        $errors = [...$errors, 'Iva obligatorio'];
                    }
                }

                if($newColumn == 'PrecioUnitario'){
                    if(isset($row[$index])){
                        if(!is_numeric($row[$index]) || strlen($row[$index]) > 18 || !preg_match('/^\d+(\.\d{1,3})?$/', $row[$index]) || $row[$index] < 0) 
                            $errors = [...$errors, 'PrecioUnitario incorrecto'];
                    }else {
                        $errors = [...$errors, 'PrecioUnitario obligatorio'];
                    }
                }

                //Campos no obligatorios 
                if($newColumn =='Foto'){
                    if(!empty($row[$index])) {
                        $urlProtocol = substr(htmlspecialchars($row[$index]), 0, 5);
                        $urlType = substr(htmlspecialchars($row[$index]), -4);
                
                        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($row[$index]), -5);
                        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) $errors = [...$errors, 'IMAGE_URL_ERROR'];  
                    }
                }
                

                if($newColumn =='Subrubro'){
                    if(isset($row[$index])) {
                        //
                    }
                }
                

                if($newColumn =='Descripcion'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 500) $errors = [...$errors, 'Descripcion muy larga'];
                    }
                }
                

                if($newColumn =='Observaciones'){
                    if(isset($row[$index])) {
                        //
                    }
                }
                

                if($newColumn =='CodigoOEM'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 50) $errors = [...$errors, 'CodigoOem muy largo'];
                    }
                }
                

                if($newColumn =='CodigoBarras'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 128) $errors = [...$errors, 'Nombre muy largo'];
                    }
                }
                

                if($newColumn =='CodigoProveedor'){
                    if(isset($row[$index])) {
                        //
                    }
                }
                

                if($newColumn =='PlanDeCuentaCompras'){
                    if(isset($row[$index])) {
                        //
                    }
                }
                

                if($newColumn =='PlanDeCuentaVentas'){
                    if(isset($row[$index])) {
                        //
                    }
                }
                

                if($newColumn =='PlanDeCuentaMercaderia'){
                    if(isset($row[$index])) {
                        //
                    }
                }
                

                if($newColumn =='Rentabilidad'){
                    if(isset($row[$index])) {
                        if(!is_numeric($row[$index]) || strlen($row[$index]) > 18 || !preg_match('/^\d+(\.\d{1,3})?$/', $row[$index]) || $row[$index] < 0) 
                            $errors = [...$errors, 'Rentabilidad incorrecto'];
                    }
                }
                

                if($newColumn =='CostoInterno'){
                    if(isset($row[$index])) {
                        if(!is_numeric($row[$index]) || strlen($row[$index]) > 18 || !preg_match('/^\d+(\.\d{1,3})?$/', $row[$index]) || $row[$index] < 0) 
                            $errors = [...$errors, 'Costo incorrecto'];
                    }
                }
                

                if($newColumn =='StockMinimo'){
                    if(isset($row[$index])){
                        if($row[$index] == "") $row[$index] = 0;
                        if(!is_numeric($row[$index]) || $row[$index] > 10 || $row[$index] < 0) 
                            $errors = [...$errors, 'StockMinimo incorrecto'];
                    }
                }


                //Mapeo Final
                $concept[$newColumn] = $row[$index];
                unset($row[$index]);
            }
            
            unset($csv);
            $numberColumn++;
            $concepts[$numberColumn] = $concept;
        }

        if(count($errors) > 0) throw new ContabiliumException($errors);
        return $concepts;
    }    
}