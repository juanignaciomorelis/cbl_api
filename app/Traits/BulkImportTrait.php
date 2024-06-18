<?php

namespace App\Traits;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\BulkImportHelper;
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
        $msg = '#!Error';
        
        //Headers
        $header=[];
        foreach ($csv[0] as $csvHeader){
            $header[] = trim(strtolower($csvHeader));
        }

        $map = [];
        foreach (config('bulkimport.concept.map') as $key => $columns){
            if ($key == 'rg 5329-2023' && $this->country != 'ar') continue;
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
                $newColumn = config('bulkimport.concept.map.'.strtolower($column));
                if (!isset($row[$index]) || $row[$index] == '') $row[$index] = null;
                
                //Campos obligatorios
                if ($newColumn == 'Nombre' && $error = $this->stringValidation($newColumn,$row[$index],true)){
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                }
                
                
                if ($newColumn == 'Codigo'){
                    if ($error = $this->stringValidation($newColumn,$row[$index],true)) {
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = mb_strtoupper($row[$index], 'UTF-8');
                        if(in_array($row[$index], $skus)) $errors = [...$errors, 'SKU_REPEATED'];

                    }
                    $skus[] = $row[$index];
                    
                }


                if($newColumn == 'AplicaRG5329'){
                    if (isset($row[$index]) && !in_array(strtoupper($row[$index]), ['SI', 'NO'])) $errors = [...$errors, 'RG5329_ERROR'];
                    $row[$index] = $helper->booleanTraslate($row[$index]);
                }


                if($newColumn == 'Tipo'){
                    if ($error = $this->expectedParametersValidation($newColumn, $row[$index])) {
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    }
                    $row[$index] = substr($row[$index],0,1);
                }


                if($newColumn == 'Estado'){
                    if ($error = $this->expectedParametersValidation($newColumn, $row[$index])) {
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    }
                    
                    $row[$index] = substr($row[$index],0,1);
                }

                
                if($newColumn == 'Moneda'){
                    if ($error = $this->expectedParametersValidation($newColumn, $row[$index])) {
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    }
                        
                    $row[$index] = substr($row[$index],0,1);
                }


                if($newColumn == 'Rubro' && $error = $this->stringValidation($newColumn, $row[$index], true)){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }


                if($newColumn == 'Iva'){
                    if(isset($row[$index])){
                        $row[$index] = str_replace(',' , '.', $row[$index]);

                        if(!in_array($row[$index], config('iva.'.$this->country))) 
                            $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IN_ERROR'];
                    }else {
                        $errors = [...$errors, $rowNumber.' : '. strtoupper($column).'_IS_REQUIRED'];
                    }
                }
                

                if($newColumn == 'PrecioUnitario' && $error = $this->floatValidation($newColumn, $row[$index], true)){
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
                }

                //Campos no obligatorios
                if($newColumn =='Foto' && !empty($row[$index]) && $error = $this->imgUrlValidate($row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Subrubro' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Descripcion'){
                    if($error = $this->floatValidation($newColumn, $row[$index])){
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = $helper->lineBreack($row[$index]);
                    }
                }
                

                if($newColumn =='Observaciones'){
                    if($error = $this->floatValidation($newColumn, $row[$index])){
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = $helper->lineBreack($row[$index]);
                    }
                }
                

                if($newColumn =='CodigoOEM' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CodigoBarras' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CodigoProveedor' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaCompras' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaVentas' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaMercaderia' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Rentabilidad' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CostoInterno' && $error = $this->floatValidation($newColumn, $row[$index])){
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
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
            if (isset($concept['Rentabilidad']) && (!$concept['CostoInterno'] || $concept['CostoInterno'] == 0))
                $concept['Rentabilidad'] = null;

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


    private function floatValidation(string $column, string $num, bool $required = false) : string {
        $num = str_replace(',' , '.', $num);
        $leng = config("bulkimport.leng.$column");
        $column = strtoupper(config("bulkimport.mapEng.concept.$column"));
        $maxLeng = $leng+4;

        if ($required && empty($num)) return  $column.'_IS_REQUIRED';

        if(!is_numeric($num)) return  $column.'_STRING_ERROR';

        //Se validan la cantidad de enteros y decimales
        $helper = new BulkImportHelper;
        $number = $helper->separateNumber($num);
        if (strlen($num) > $maxLeng || strlen($number['int']) > $leng || strlen($number['decimals']) > 3)
            return $column.'_MAX_DIGITS_ERROR';
    }


    private function stringValidation(string $column, string $str, bool $required = false) : string {
        $leng = config("bulkimport.leng.$column");
        $column = strtoupper(config("bulkimport.mapEng.concept.$column"));

        if ($required && empty($str)) return  $column.'_IS_REQUIRED';

        if(strlen($str) > $leng) return $column.'_MAX_LIMIT_ERROR';
        
    }


    private function imgUrlValidate(string $url) : string {
        $leng = config("bulkimport.leng.Foto");
        $column = strtoupper(config("bulkimport.mapEng.concept.Foto"));

        if(strlen($url) > $leng) return $column.'_MAX_LIMIT_ERROR';

        $urlProtocol = substr(htmlspecialchars($url), 0, 5);
        $urlType = substr(htmlspecialchars($url), -4);

        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($url), -5);
        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) return $column.'_ERROR';
    }

    
    private function expectedParametersValidation(string $column, string $str) : string {
        $column = config("bulkimport.mapEng.concept.$column");
        if (empty($str)) return  strtoupper($column).'_IS_REQUIRED';

        if(!in_array($str, config('bulkimport.'.strtolower($column)))) return strtoupper($column).'_IN_ERROR';
    }

}