<?php

namespace App\Traits;

use App\Exceptions\ContabiliumException;
use App\Http\Helper\BulkImportHelper;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Redis\BulkImportRedis;
use SebastianBergmann\Type\VoidType;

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
                    $errors = [...$errors, $error];
                }
                
                if ($newColumn == 'Codigo'){
                    if ($error = $this->stringValidation($newColumn,$row[$index],true)) {
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = mb_strtoupper($row[$index], 'UTF-8');
                        if(in_array($row[$index], $skus)) $errors = [...$errors, 'SKU_REPEATED'];
                    }
                    
                    $skus[] = $row[$index];
                }


                if($newColumn == 'AplicaRG5329' && isset($row[$index])){
                    if (!in_array(strtoupper($row[$index]), ['SI', 'NO', '1', '0'], true)){
                        $errors = [...$errors, 'RG5329_ERROR'];
                    } else{
                        $row[$index] = $this->helper->booleanTraslate($row[$index]);
                    }
                }elseif($newColumn == 'AplicaRG5329' && !isset($row[$index])){
                    $row[$index] = 0;
                }


                if($newColumn == 'Tipo' && $error = $this->expectedParametersValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }


                if($newColumn == 'Estado' && $error = $this->expectedParametersValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }

                
                if($newColumn == 'Moneda' && $error = $this->expectedParametersValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }


                if($newColumn == 'Rubro' && $error = $this->stringValidation($newColumn, $row[$index], true)){
                    $errors = [...$errors, $error];
                }


                if($newColumn == 'Iva' && $error = $this->expectedParametersValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }

                if ($newColumn == 'DetalleIva' && $error = $this->stringValidation($newColumn,$row[$index])){
                    $errors = [...$errors, $error];
                }
                
                if ($newColumn == 'DetalleIva') {
                    $row[$index] = utf8_encode($row[$index]); //Puede venir con caracteres especiales esta columna/fila
                }

                if($newColumn == 'PrecioUnitario' && $error = $this->floatValidation($newColumn, $row[$index], true)){
                    $errors = [...$errors, $error];
                }

                //Campos no obligatorios
                if($newColumn =='Foto' && !empty($row[$index]) && $error = $this->imgUrlValidate($row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='SubRubro' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Descripcion' && isset($row[$index])){
                    if($error = $this->stringValidation($newColumn, $row[$index])){
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = $this->helper->lineBreack($row[$index]);
                    }
                }
                

                if($newColumn =='Observaciones' && isset($row[$index])){
                    if($error = $this->stringValidation($newColumn, $row[$index])){
                        $errors = [...$errors, $error];
                    } else {
                        $row[$index] = $this->helper->lineBreack($row[$index]);
                    }
                }
                

                if($newColumn =='CodigoOEM' && isset($row[$index])  && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CodigoBarras' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CodigoProveedor' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaCompras' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaVentas' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='PlanDeCuentaMercaderia' && isset($row[$index]) && $error = $this->stringValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='Rentabilidad' && isset($row[$index]) && $error = $this->floatValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='CostoInterno' && isset($row[$index]) && $error = $this->floatValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
                

                if($newColumn =='StockMinimo' && isset($row[$index]) && $error = $this->intValidation($newColumn, $row[$index])){
                    $errors = [...$errors, $error];
                }
    
                
                //Mapeo Final
                if (!empty($errors)){
                    $row[$index] = mb_substr($row[$index], 0, 500, 'UTF-8');
                    $engName = config("bulkimport.concept.mapEng.$newColumn");
                    $conceptError[$rowNumber][$engName] = ['code' => $errors[0]];
                }

                if (!isset($row[$index]) || $row[$index] == '') $concept[$newColumn] = null;
                    else $concept[$newColumn] = (string)$row[$index];

                $errors = [];
                unset($row[$index]);
            }
            
            //Se quita la rentabilidad si no hay costo interno
            if (isset($concept['Rentabilidad']) && (!$concept['CostoInterno'] || $concept['CostoInterno'] == 0))
                $concept['Rentabilidad'] = null;

            //Se guardan los errores
            if (!empty($conceptError[$rowNumber])){
                $concept['Errores'] = json_encode($conceptError[$rowNumber]);
                $concepts['errors'] = 1;
            }
            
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
        if ($required && !isset($num)) return 'IS_REQUIRED';
        
        $msg = null;
        $float = str_replace(',' , '.', $num);
        $leng = config("bulkimport.leng.$column");
        $maxLeng = $leng+4;


        if (!is_numeric($float)) $msg =  'STRING_ERROR';

        if ($float < 0) $msg = 'MIN_ERROR';

        if ($msg) return $msg;

        //Se validan la cantidad de enteros y decimales
        $number = $this->helper->separateNumber($float);
        if (strlen($float) > $maxLeng || strlen($number['int']) > $leng || strlen($number['decimals']) > 3)
            return 'MAX_DIGITS_ERROR';

        $num = $float;
    }


    private function stringValidation(string $column, string|null $str, bool $required = false) {
        $leng = config("bulkimport.leng.$column");

        if ($required && empty($str)) return  'IS_REQUIRED';

        if(strlen($str) > $leng) return 'MAX_LIMIT_ERROR';
        
    }


    private function imgUrlValidate(string $url) {
        $leng = config("bulkimport.leng.Foto");
        if(strlen($url) > $leng) return 'MAX_LIMIT_ERROR';

        $urlProtocol = substr(htmlspecialchars($url), 0, 5);
        $urlType = substr(htmlspecialchars($url), -4);

        if($urlType == 'jpeg') $urlType = substr(htmlspecialchars($url), -5);
        if( $urlProtocol != 'https' || !in_array($urlType, config('concepts.imageType'))) return 'IMAGE_URL_ERROR';
    }

    
    private function expectedParametersValidation(string $column, string|null &$str) {
        if (!isset($str)) return  'IS_REQUIRED';
        
        $str = strtoupper($str);
        $column = config("bulkimport.concept.mapEng.$column");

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

        if(!in_array(str_replace(',' , '.', $str), $expected)) return 'IN_ERROR';
        $str = strtoupper($str);
        if($column == 'iva') $str = str_replace(',' , '.', $str);
        if($column == 'currency') $str = $this->helper->sanatizeCurrency($str);
        if($column == 'type' || $column == 'status') $str = substr($str,0,1);
    }


    private function intValidation(string $column, string|null &$num, bool $required = false) {
        if ($required && !isset($num)) return 'IS_REQUIRED';

        $leng = config("bulkimport.leng.$column");
        $msg = null;
        $int = str_replace(',' , '.', $num);

        if($int === '0') $int = 0;

        if (!is_numeric($int)) {
            $msg = 'STRING_ERROR';
        }elseif (strpos($int, '.')) {
            $msg =  'INT_ERROR';
        }elseif($int < 0) {
            $msg =  'MIN_ERROR';
        }elseif (strlen($int) > $leng) {
            $msg = 'MAX_ERROR';
        }

        if($msg) return $msg;
            else $num = $int;
    }
}