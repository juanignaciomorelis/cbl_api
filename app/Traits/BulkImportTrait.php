<?php

namespace App\Traits;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\BulkImportHelper;
use App\Models\Country;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Redis\BulkImportRedis;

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
        $csv = $this->readCsv($file);
        
        return $this->makeConcept($csv);
    }

    protected function makeConcept($csv){
        $errors = [];
        
        //Headers
        $header=[];
        foreach ($csv[0] as $csvHeader){
            $header[] = trim(strtolower($csvHeader));
        }

        $map = [];
        foreach (config('bulkimport.concept.map') as $key => $columns){
            if ($key == 'RG 5329-2023' && $this->country != 'ar') continue;
            $map[] = trim(strtolower($key));
        }

        sort($map);
        sort($header);

        if ($map != $header) throw new ContabiliumException('BULK_IMPORT_CSV_DISTINC');
        unset($map , $header);

        $header = $csv[0];
        unset($csv[0]);

        $helper = new BulkImportHelper;

        $concepts = [];
        $rowNumber = 1;
        $skus = [];
        foreach ($csv as $row){
            $concept = [];
            $concept['IDUsuario'] = $this->id;

            foreach ($header as $index => $column){
                $column = trim($column);
                
                //Mapeo
                $newColumn = config("bulkimport.concept.map.$column");                
                if (!isset($row[$index]) || $row[$index] == '') $row[$index] = null;                

                //Campos obligatorios
                if ($newColumn == 'Nombre'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 500) $errors = [...$errors, $rowNumber.' : '.strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }else {
                        $errors = [...$errors, $rowNumber.' : '.strtoupper($column).'_IS_REQUIRED'];
                    }
                }
                
                if ($newColumn == 'Codigo'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 50) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                            else $row[$index] = mb_strtoupper($row[$index], 'UTF-8');
                        if(in_array($row[$index], $skus)) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'._REPEATED'];
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                    $skus[] = $row[$index];
                } 

                if($newColumn == 'AplicaRG5329'){
                    if ($this->country == 'ar' && empty($row[$index])) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    if (isset($row[$index]) && !in_array(strtoupper($row[$index]), ['SI', 'NO'])) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_ERROR'];
                    $row[$index] = $helper->booleanTraslate($row[$index]);
                }

                if($newColumn == 'Tipo'){
                    if(!empty($row[$index])){
                        $row[$index] = strtoupper($row[$index]);
                        if(!in_array($row[$index], ['P','S'])) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IN_ERROR']; 
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }

                if($newColumn == 'Estado'){
                    if(!empty($row[$index])){
                        $row[$index] = strtoupper($row[$index]);
                        if(!in_array($row[$index], ['A','I'])) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IN_ERROR']; 
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }

                
                if($newColumn == 'Moneda'){
                    if(!empty($row[$index])){
                        $row[$index] = strtoupper($row[$index]);
                        if(!in_array($row[$index], config('bulkimport.currency.'.$this->country))) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IN_ERROR'];
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }

                if($newColumn == 'Rubro'){
                    if(!empty($row[$index])){
                        if(strlen($row[$index]) > 128) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'.IN_ERROR'];
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }

                if($newColumn == 'Iva'){
                    if(isset($row[$index])){
                        if (strpos($row[$index], '.')) {
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_DOT_ERROR'];
                        } else {
                            $row[$index] = str_replace(',' , '.', $row[$index]);
                            if(!in_array($row[$index], config('iva.'.$this->country))) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'.IN_ERROR'];
                        }
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }

                if($newColumn == 'PrecioUnitario'){
                    if(isset($row[$index])){
                        if (strpos($row[$index], '.')) {
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_DOT_ERROR'];
                        } else {
                            $row[$index] = str_replace(',' , '.', $row[$index]);

                            if(!is_numeric($row[$index]) || strlen($row[$index]) > 19 || $row[$index] < 0){
                                $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_ERROR'];
                            } else {
                                //Se validan la cantidad de enteros y decimales
                                $number = $helper->separateNumber($row[$index]);
                                if( strlen($number['int']) > 15 || strlen($number['decimals']) > 3) 
                                    $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'MAX_DIGITS_ERROR'];
                            }
                        }
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }

                //Campos no obligatorios 
                if($newColumn =='Foto'){
                    if(!empty($row[$index])) {
                        if (strlen($row[$index]) > 150) {
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_ERROR'];
                        } else {
                            $urlProtocol = substr(htmlspecialchars($row[$index]), 0, 5);
                            $urlType = substr(htmlspecialchars($row[$index]), -4);
                    
                            if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($row[$index]), -5);
                            if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) 
                                $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_ERROR']; 
                        } 
                    }
                }
                

                if($newColumn =='Subrubro'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 128) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='Descripcion'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 500) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='Observaciones'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 500) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR']; //Valor maximo del text en SQL                        
                    }
                }
                

                if($newColumn =='CodigoOEM'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 50) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='CodigoBarras'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 128) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='CodigoProveedor'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='PlanDeCuentaCompras'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='PlanDeCuentaVentas'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='PlanDeCuentaMercaderia'){
                    if(isset($row[$index])) {
                        if(strlen($row[$index]) > 150) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_MAX_LIMIT_ERROR'];
                    }
                }
                

                if($newColumn =='Rentabilidad'){
                    if(isset($row[$index])) {
                        if (strpos($row[$index], '.')){
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_DOT_ERROR'];
                        } else {
                            $row[$index] = str_replace(',' , '.', $row[$index]);

                            if(!is_numeric($row[$index]) || strlen($row[$index]) > 10 || $row[$index] < 0){
                                $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_ERROR'];
                            } else {
                                //Se validan la cantidad de enteros y decimales
                                $number = $helper->separateNumber($row[$index]);
                                if( strlen($number['int']) > 6 || strlen($number['decimals']) > 3) 
                                    $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'MAX_DIGITS_ERROR'];
                            }
                        }                       

                    }
                }
                

                if($newColumn =='CostoInterno'){
                    if(isset($row[$index])) {
                        if (strpos($row[$index], '.')){
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_DOT_ERROR'];
                        } else {
                            $row[$index] = str_replace(',' , '.', $row[$index]);

                            if(!is_numeric($row[$index]) || strlen($row[$index]) > 13 || $row[$index] < 0){
                                $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_ERROR'];
                            } else {
                                //Se validan la cantidad de enteros y decimales
                                $number = $helper->separateNumber($row[$index]);
                                if( strlen($number['int']) > 9 || strlen($number['decimals']) > 3) 
                                    $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'MAX_DIGITS_ERROR'];
                            }
                        }                                                
                    }
                }
                

                if($newColumn =='StockMinimo'){
                    if(isset($row[$index])){
                        if($row[$index] === '0') $row[$index] = 0;
                        
                        if(is_numeric($row[$index]) && strlen($row[$index]) <= 4 && $row[$index] >= 0 ){
                            if (strpos($row[$index], '.')) $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_INT_ERROR'];
                        }else{
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_ERROR'];
                        } 
                            
                    }
                }


                //Mapeo Final
                $concept[$newColumn] = $row[$index];
                unset($row[$index]);
            }
            
            //Se quita la rentabilidad si no hay costo interno
            if (isset($concept['Rentabilidad'])){
                if (!$concept['CostoInterno'] || $concept['CostoInterno'] == 0)  
                    $concept['Rentabilidad'] = null;
            }

            unset($csv);
            $concepts[$rowNumber] = $concept;
            $rowNumber++;
        }
        unset($rowNumber, $skus);

        if(count($errors) > 0) throw new ContabiliumException($errors);
        return $concepts;
    }
    

    private function checkRunning() : void {
        $redis = new BulkImportRedis();
        if($redis->BulkImportRunning()) throw new ContabiliumException('BULK_IMPORT_RUNNING');
        unset($redis);        
    }

    
    private function readCsv($file) : array {
        $csvLines = file($file, FILE_SKIP_EMPTY_LINES);
        
        if (count($csvLines) < 2) throw new ContabiliumException('BULK_IMPORT_EMPTY_CSV');

        //Cantidad maxima
        if (count($csvLines) -1 > config('bulkimport.concept.max')) throw new ContabiliumException('BULK_IMPORT_MAX_ERROR');
        
        
        return array_map('str_getcsv', $csvLines);
    }
}