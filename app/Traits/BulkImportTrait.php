<?php

namespace App\Traits;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\BulkImportHelper;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Redis\BulkImportRedis;

use function PHPUnit\Framework\returnSelf;

trait BulkImportTrait
{
    private int $id;
    private string $country;

    public function __construct() {
        $this->id = JWTAuth::id();
        $this->country = JWTAuth::country();
    }

    //To Do Switch entre Conceptos y Variantes
    protected function csv($file){
        $this->checkRunning();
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
        $skus = [];
        foreach ($csv as $row){
            $concept = [];
            $concept['IDUsuario'] = $this->id;

            foreach ($header as $index => $column){
                $column = trim($column);
                
                //Mapeo
                if (config("bulkimport.concept.map.$column")) $newColumn = config("bulkimport.concept.map.$column");
                    else continue;
                
                $row[$index] = htmlspecialchars($row[$index], ENT_QUOTES, 'UTF-8');

                //Campos obligatorios
                if ($newColumn == 'Nombre'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 500) $errors = [...$errors, $numberColumn.'.Nombre muy largo'];
                    }else {
                        $errors = [...$errors, $numberColumn.'.Nombre obligatorio'];
                    }
                }
                
                if ($newColumn == 'Codigo'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 50) $errors = [...$errors, $numberColumn.'.sku muy largo'];
                            else $row[$index] = mb_strtoupper($row[$index], 'UTF-8');
                        if(in_array($row[$index], $skus)) $errors = [...$errors, $numberColumn.'.sku repetido'];
                    }else {
                        $errors = [...$errors, $numberColumn.'.Codigo obligatorio'];
                    }
                    $skus[] = $row[$index];
                } 

                if($newColumn == 'AplicaRG5329'){
                    $row[$index] = $helper->booleanTraslate($row[$index]);
                }

                if($newColumn == 'Tipo'){
                    if(!empty($row[$index])){
                        if(!in_array($row[$index], ['P','S'])) $errors = [...$errors, $numberColumn.'.Tipo incorrecto']; 
                    }else {
                        $errors = [...$errors, $numberColumn.'.Tipo obligatorio'];
                    }
                }

                if($newColumn == 'Estado'){
                    if(!empty($row[$index])){
                        if(!in_array($row[$index], ['A','I'])) $errors = [...$errors, $numberColumn.'.Estado incorrecto']; 
                    }else {
                        $errors = [...$errors, $numberColumn.'.Estado obligatorio'];
                    }
                }

                
                if($newColumn == 'Moneda'){
                    if(!empty($row[$index])){
                        if(!in_array($row[$index], config('bulkimport.currency.'.$this->country))) $errors = [...$errors, $numberColumn.'.Moneda incorrecta'];
                    }else {
                        $errors = [...$errors, $numberColumn.'.Moneda obligatoria'];
                    }
                }

                if($newColumn == 'Rubro'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 128) $errors = [...$errors, $numberColumn.'.Rubro muy largo'];
                    }else {
                        $errors = [...$errors, $numberColumn.'.Rubro obligatorio'];
                    }
                }

                if($newColumn == 'Iva'){
                    if(isset($row[$index])){
                        $row[$index] = str_replace(',' , '.', $row[$index]);
                        if(!in_array($row[$index], config('iva.'.$this->country))) $errors = [...$errors, $numberColumn.'.Iva incorrecto'];
                    }else {
                        $errors = [...$errors, $numberColumn.'.Iva obligatorio'];
                    }
                }

                if($newColumn == 'PrecioUnitario'){
                    if(isset($row[$index])){
                        if(!is_numeric($row[$index]) || strlen($row[$index]) > 18 || !preg_match('/^\d+(\.\d{1,3})?$/', $row[$index]) || $row[$index] < 0) 
                            $errors = [...$errors, $numberColumn.'.PrecioUnitario incorrecto'];
                    }else {
                        $errors = [...$errors, $numberColumn.'.PrecioUnitario obligatorio'];
                    }
                }

                //Campos no obligatorios 
                if($newColumn =='Foto'){
                    if(!empty($row[$index])) {
                        $urlProtocol = substr(htmlspecialchars($row[$index]), 0, 5);
                        $urlType = substr(htmlspecialchars($row[$index]), -4);
                
                        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($row[$index]), -5);
                        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) $errors = [...$errors, $numberColumn.'.IMAGE_URL_ERROR'];  
                    }
                }
                

                if($newColumn =='Subrubro'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 128) $errors = [...$errors, $numberColumn.'.Subrubro muy largo'];
                    }
                }
                

                if($newColumn =='Descripcion'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 500) $errors = [...$errors, $numberColumn.'.Descripcion muy larga'];
                    }
                }
                

                if($newColumn =='Observaciones'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 2147483647) $errors = [...$errors, $numberColumn.'.Observacion muy larga']; //Valor maximo del text en SQL                        
                    }
                }
                

                if($newColumn =='CodigoOEM'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 50) $errors = [...$errors, $numberColumn.'.CodigoOem muy largo'];
                    }
                }
                

                if($newColumn =='CodigoBarras'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 128) $errors = [...$errors, $numberColumn.'.Nombre muy largo'];
                    }
                }
                

                if($newColumn =='CodigoProveedor'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $numberColumn.'.CodigoProveedor muy largo'];
                    }
                }
                

                if($newColumn =='PlanDeCuentaCompras'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $numberColumn.'.PlanDeCuentaCompras muy largo'];
                    }
                }
                

                if($newColumn =='PlanDeCuentaVentas'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $numberColumn.'.PlanDeCuentaVentas muy largo'];
                    }
                }
                

                if($newColumn =='PlanDeCuentaMercaderia'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $numberColumn.'.PlanDeCuentaMercaderia muy largo'];
                    }
                }
                

                if($newColumn =='Rentabilidad'){
                    if(isset($row[$index]) && $row[$index] != '') {
                        if(!is_numeric($row[$index]) || strlen($row[$index]) > 18 || !preg_match('/^\d+(\.\d{1,3})?$/', $row[$index]) || $row[$index] < 0) 
                            $errors = [...$errors, $numberColumn.'.Rentabilidad incorrecto'];
                    }
                }
                

                if($newColumn =='CostoInterno'){
                    if(isset($row[$index]) && $row[$index] != '') {
                        if(!is_numeric($row[$index]) || strlen($row[$index]) > 18 || !preg_match('/^\d+(\.\d{1,3})?$/', $row[$index]) || $row[$index] < 0) 
                            $errors = [...$errors, $numberColumn.'.Costo incorrecto'];
                    }
                }
                

                if($newColumn =='StockMinimo'){
                    if(isset($row[$index])){
                        if($row[$index] == "") $row[$index] = 0;
                        if(!is_numeric($row[$index]) || $row[$index] > 10 || $row[$index] < 0) 
                            $errors = [...$errors, $numberColumn.'.StockMinimo incorrecto'];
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
        unset($numberColumn, $skus);

        if(count($errors) > 0) throw new ContabiliumException($errors);
        return $concepts;
    }
    

    private function checkRunning() : void {
        $redis = new BulkImportRedis();
        if($redis->BulkImportRunning()) throw new ContabiliumException('BULK_IMPORT_RUNNING');
        unset($redis);        
    }
}