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
    private \App\Http\Helper\BulkImportHelper $helper;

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

        $this->helper = new BulkImportHelper;

        $concepts = [];
        $concepts['errors'] = 0;
        $conceptError = [];
        $rowNumber = 1;
        $skus = [];
        foreach ($csv as $row){
            $concept = [];
            $concept['IDUsuario'] = $this->id;
            $concept['Errores'] = null;

            foreach ($header as $index => $column){
                $column = trim($column);
                $row[$index] = trim($row[$index]);
                
                //Mapeo
                $newColumn = config('bulkimport.concept.map.'.strtolower($column));
                if (!isset($row[$index]) || $row[$index] == '') $row[$index] = null;

                
                //Campos obligatorios
                if ($newColumn == 'Nombre' && $error = $this->stringValidation($newColumn,$row[$index],true)){
                    $field = substr($row[$index], 0,500);
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                }
                
                
                if ($newColumn == 'Codigo'){
                    if ($error = $this->stringValidation($newColumn,$row[$index],true)) {
                        $field = substr($row[$index], 0,500);
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = mb_strtoupper($row[$index], 'UTF-8');
                        if(in_array($row[$index], $skus)) $errors = [...$errors, 'SKU_REPEATED'];
                    }
                    
                    $skus[] = $row[$index];
                }


                if($newColumn == 'AplicaRG5329'){
                    if (isset($row[$index]) && !in_array(strtoupper($row[$index]), ['SI', 'NO']))
                        $errors = [...$errors, 'RG5329_ERROR'];

                    $row[$index] = $this->helper->booleanTraslate($row[$index]);
                }


                if($newColumn == 'Tipo'){
                    if ($error = $this->expectedParametersValidation($newColumn, $row[$index])) {
                        $field = substr($row[$index], 0,500);
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    }
                    $row[$index] = substr($row[$index],0,1);
                }


                if($newColumn == 'Estado'){
                    if ($error = $this->expectedParametersValidation($newColumn, $row[$index])) {
                        $field = substr($row[$index], 0,500);
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    }
                    
                    $row[$index] = substr($row[$index],0,1);
                }

                
                if($newColumn == 'Moneda' && $error = $this->expectedParametersValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                    $row[$index] = substr($row[$index],0,3);
                }


                if($newColumn == 'Rubro' && $error = $this->stringValidation($newColumn, $row[$index], true)){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }


                if($newColumn == 'Iva' && $error = $this->expectedParametersValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn == 'PrecioUnitario' && $error = $this->floatValidation($newColumn, $row[$index], true)){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
                }

                //Campos no obligatorios
                if($newColumn =='Foto' && !empty($row[$index]) && $error = $this->imgUrlValidate($row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Subrubro' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Descripcion' && isset($row[$index])){
                    if($error = $this->stringValidation($newColumn, $row[$index])){
                        $field = substr($row[$index], 0,500);
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = $this->helper->lineBreack($row[$index]);
                    }
                }
                

                if($newColumn =='Observaciones' && isset($row[$index])){
                    if($error = $this->stringValidation($newColumn, $row[$index])){
                        $field = substr($row[$index], 0,500);
                        $row[$index] = $msg;
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = $this->helper->lineBreack($row[$index]);
                    }
                }
                

                if($newColumn =='CodigoOEM' && isset($row[$index])  && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CodigoBarras' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CodigoProveedor' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaCompras' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaVentas' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaMercaderia' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = $msg;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Rentabilidad' && isset($row[$index]) && $error = $this->floatValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CostoInterno' && isset($row[$index]) && $error = $this->floatValidation($newColumn, $row[$index])){
                    $field = substr($row[$index], 0,500);
                    $row[$index] = 0;
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='StockMinimo' && isset($row[$index])){
                    if($row[$index] === '0') $row[$index] = 0;
                        
                    if(is_numeric($row[$index]) && strlen($row[$index]) <= 4 && $row[$index] >= 0 ){
                        if (strpos($row[$index], '.')) $errors = [...$errors, 'INT_ERROR'];
                    }else{
                        $errors = [...$errors, 'ERROR'];
                    }

                }

                //Mapeo Final
                $concept[$newColumn] = $row[$index];

                if (!empty($errors)){
                    $conceptError[$rowNumber][$newColumn] = ['code' => $errors[0], 'field' => $field];
                } 
                    

                $errors = [];
                unset($row[$index]);
            }
            
            //Se quita la rentabilidad si no hay costo interno
            if (isset($concept['Rentabilidad']) && (!$concept['CostoInterno'] || $concept['CostoInterno'] == 0))
                $concept['Rentabilidad'] = null;

            if (!empty($conceptError[$rowNumber])){
                $concept['Errores'] = json_encode($conceptError[$rowNumber]);
                $concepts['errors'] = 1;
            }

            if (!$concepts['errors']) unset($concept['Errores']);

            unset($csv);
            $concepts[$rowNumber] = $concept;
            $rowNumber++;
        }
        unset($rowNumber, $skus);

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


    private function floatValidation(string $column, string|null &$num, bool $required = false) {
        $num = str_replace(',' , '.', $num);
        $leng = config("bulkimport.leng.$column");
        $column = strtoupper(config("bulkimport.mapEng.concept.$column"));
        $maxLeng = $leng+4;

        if ($required && !isset($num)) return  $column.'_IS_REQUIRED';

        if(!is_numeric($num)) return  $column.'_STRING_ERROR';

        //Se validan la cantidad de enteros y decimales
        $number = $this->helper->separateNumber($num);
        if (strlen($num) > $maxLeng || strlen($number['int']) > $leng || strlen($number['decimals']) > 3)
            return $column.'_MAX_DIGITS_ERROR';
    }


    private function stringValidation(string $column, string|null $str, bool $required = false) {
        $leng = config("bulkimport.leng.$column");
        $column = strtoupper(config("bulkimport.mapEng.concept.$column"));

        if ($required && empty($str)) return  $column.'_IS_REQUIRED';

        if(strlen($str) > $leng) return $column.'_MAX_LIMIT_ERROR';
        
    }


    private function imgUrlValidate(string $url) {
        $leng = config("bulkimport.leng.Foto");
        $column = strtoupper(config("bulkimport.mapEng.concept.Foto"));

        if(strlen($url) > $leng) return $column.'_MAX_LIMIT_ERROR';

        $urlProtocol = substr(htmlspecialchars($url), 0, 5);
        $urlType = substr(htmlspecialchars($url), -4);

        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($url), -5);
        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) return $column.'_ERROR';
    }

    
    private function expectedParametersValidation(string $column, string &$str) {
        $str = strtoupper($str);
        $column = config("bulkimport.concept.mapEng.$column");
        if (!isset($str)) return  strtoupper($column).'_IS_REQUIRED';

        switch ($column) {
            case 'currency':
                $expected = config('bulkimport.'.strtolower($column).'.'.$this->country);
                break;
            case 'iva':
                $expected = config('iva.'.$this->country);
                break;
            default:
                $expected = config('bulkimport.'.strtolower($column));
                break;
        }

        if(!in_array($str, $expected)) return strtoupper($column).'_IN_ERROR';
    }
}