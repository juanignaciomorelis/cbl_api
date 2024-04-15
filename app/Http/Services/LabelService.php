<?php

namespace App\Http\Services;

use TCPDF;

use App\Exceptions\ContabiliumException;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exports\LabelExport;
use Maatwebsite\Excel\Facades\Excel;

class LabelService extends Service
{
    protected \TCPDF $pdf;
    private string $barcodeType;
    private string $orientation;
    private int $quantity;

    private int $width;
    private int $height;
    private string $resolution;

    private array $style;

    private $userConfig;

    private string $sizeConfig;

    function __construct(){
        $this->pdf = new TCPDF();
        $this->userConfig = new ConfiguracionUsuarioRepository(JWTAuth::id(),JWTAuth::country());

        $this->pdf->SetMargins(1, 3, 1);
        $this->pdf->SetHeaderMargin(0);
        $this->pdf->SetFooterMargin(0);
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->setAutoPageBreak(true,0);        
    }

    public function getUserLabelConfig(){
        if (!$this->userConfig->getUserLabelConfig()) throw new ContabiliumException('ENTITY_NOT_FOUND');

        return json_decode($this->userConfig->getUserLabelConfig()->Valor);
    }


    public function store($payload){
        $csv = ($payload['printer'] == 'CSV');
        $this->quantity = $payload['labelQuantity'];
        
        if (!$csv){
            $this->width    = $payload['labelSize']['width'];
            $this->height   = $payload['labelSize']['height'];
            $this->resolution   = $this->width.'x'.$this->height;
            $this->sizeConfig = 'labels.sizeConfig.'.$this->resolution;
            if(!config($this->sizeConfig))throw new ContabiliumException("LABEL_SIZE_NOT_FOUND");
            
            $this->style = $this->barcodeStyle();
            $this->barcodeType = $payload['barcodeFormat'];

            match($payload['printer']){
                'Etiquetas' => $this->labelPdf($payload),
                'A4' => $this->A4pdf($payload),
             };   
        }

        //saveLabelConfig
        $this->setLabelConfig($payload);
        
        if($csv) return $this->exportCsv($payload['dataField']);
        return $this->pdf->Output('', 'S');
    }


    private function setLabelConfig($payload) : void {
        $key    = array_key_first($payload['dataField']);
        $fields = array_filter($payload['dataField'][$key], function($field) { return !is_null($field); });
        unset($key);

        $fields = array_keys($fields);
        $fields = array_diff($fields, ['currencySymbol']);

        $json = [
            "printer" => $payload['printer'],
            "barcodeFormat" => ($this->barcodeType ?? null),
            "labelSize" => ($this->resolution ?? null),
            "labelQuantity" => $payload['labelQuantity'],
            "dataField" => $fields,
        ];

        if (!$this->userConfig->getUserLabelConfig()) $this->userConfig->saveLabelConfig(json_encode($json));
        if ($this->userConfig->getUserLabelConfig()) $this->userConfig->updateLabelConfig(json_encode($json));
    }


    private function labelPdf($payload){
        list($this->width, $this->height) = [$this->height, $this->width];
        $this->orientation = 'L';

        foreach ($payload['dataField'] as $product){
            $product = $this->sanatize($product);

            $this->makeLabel($product);
        }        
    }


    private function A4pdf($payload){
        $this->orientation = 'P';
        
        $duplicatedProducts = []; 
        
        foreach ($payload['dataField'] as $product) {
            if (isset($this->quantity) && is_numeric($this->quantity) && $this->quantity > 1) {
                $quantity = intval($this->quantity);
                for ($i = 0; $i < $quantity; $i++) {
                    $duplicatedProducts[] = $product;
                }
            } else {
                $duplicatedProducts[] = $product;
            }
        }
        
        $html = '';
        $productCount = 0;
        $style = $this->htmlStylesA4();
        $totalProducts = count($duplicatedProducts);
        
        $label = config($this->sizeConfig.'.label');
        $totalRows = config($this->sizeConfig.'.table.rows');
        $totalCols = config($this->sizeConfig.'.table.colums');
        
        if ($productCount % $totalRows == 0 || $productCount == 0) $this->pdf->AddPage('P', 'A4'); 
        foreach ($duplicatedProducts as $product){
            $product = $this->sanatize($product);

            if ($productCount % $totalRows == 0 || $productCount == 0 || $totalProducts == $productCount) $html .= '<table cellspacing="' . config($this->sizeConfig.'.table.spaceCell') . '" cellpadding="0" width="100%">';
            if ($productCount % $totalCols == 0) $html .= '<tr>';
            
            $html .= '<td class="labelBorder" width="'.$label['width']. '" height="'.$label['height'].'">';
            $html .= $this->makeLabel($product);
            $html .= '</td>';

            $productCount++;
            if ($productCount % $totalCols == 0 || $productCount == $totalProducts)$html .= '</tr>';
            if ($productCount % $totalRows == 0 && $this->height !== 32) 
                $html .= '<tr> <td height="' .config($this->sizeConfig.'.table.spaceRow').'" colspan="' . $totalCols . '"></td></tr>';
            if ($productCount % $totalRows == 0 || $productCount == $totalProducts) 
                $html .= '</table>';
        }

        if ($productCount % $totalRows == 0 || $productCount == 0 || $totalProducts == $productCount) $this->pdf->writeHTML($style.$html, true, false, true, false, '');
    }


    private function makeLabel($product){
        if ($this->orientation == 'L') {
            for ($i = 0; $i < $this->quantity; $i++) {
                $this->pdf->AddPage('L', [$this->height, $this->width]);
        
                $style = $this->htmlStyles();;
                $html = '';
                if(isset($product['name'])) $html .= '<p class="title" margin="0">' . htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'). '</p>';
                if(isset($product['code'])) $html .= '<p class="sku" margin="0">' . htmlspecialchars($product['code'], ENT_QUOTES, 'UTF-8') . '</p>';
                if(isset($product['price'])) $html .= '<p class="price" margin="0">' . $product['currencySymbol'] . $product['price'] . '</p>';
                
                if ($html) $this->pdf->writeHTML($style.$html, true, false, true, false, '');

                if (isset($product['barcode'])){
                    if($html) $this->pdf->Ln(1);
                    $barcodeWidth = $this->height - 4;
                                        
                    $this->pdf->write1DBarcode($product['barcode'], $this->barcodeType, null, null, $barcodeWidth, null, 0.4, $this->style, 'B');
                }
            }
        }


        if ($this->orientation == 'P') {
            $isExist = (isset($product['code']) || isset($product['name']) || isset($product['price']) || isset($product['barcode']));
        
            $barcodeHeight = config($this->sizeConfig.'.label.barcodeHeigth');
            
            $topSpace = 10;
            $cellSpace = config($this->sizeConfig.'.label.cellSpace');

            $topSpace += isset($product['code']) ? 0 : $cellSpace;
            $topSpace += isset($product['name']) ? 0 : $cellSpace;
            $topSpace += isset($product['price']) ? 0 : $cellSpace;
            $topSpace += isset($product['barcode']) ? 0 :  $barcodeHeight + 3;

            if ($isExist)$html = '<table><tr><td class="noSpacing" height="' . $topSpace . '"></td></tr><tr><td class="item">';

            if (isset($product['name'])) $html .= '<table><tr><td><p class="title" margin="0">' . htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') . '</p></td></tr></table>';
            if (isset($product['code'])) $html .= '<table><tr><td><p class="sku" margin="0">' . htmlspecialchars($product['code'], ENT_QUOTES, 'UTF-8') . '</p></td></tr></table>';
            if (isset($product['price'])) $html .= '<table><tr><td><p class="price" margin="0">' . $product['currencySymbol'] . $product['price'] . '</p></td></tr></table>';

            if (isset($product['barcode'])){
                $data = $this->pdf->serializeTCPDFtagParameters([$product['barcode'], $this->barcodeType, '', '', '', $barcodeHeight, 0.9, $this->style, 'T']);
                if ($isExist)$html .= '<table><tr><td class="noSpacing" height="3"></td></tr></table>';
                $html .= '<tcpdf method="write1DBarcode" params="'.$data.'" />';
            } 
                
          
            if ($isExist)$html .= '</td></tr></table>';
            return $html;
        }
    }
    

    private function barcodeStyle() {
        // Define barcode style
        return array(
            'position' => 'C',
            'align' => 'C',
            'stretch' => true,
            'fitwidth' => true, //Ajusta el width al tamano del barcode
            'cellfitalign' => 'C',
            'border' => false, //Borde
            'hpadding' => 2,
            'vpadding' => 'auto',
            'fgcolor' => array(0,0,0),
            'bgcolor' => null, //array(255,255,255),
            'text' => true,
            'font' => 'helvetica',
            'fontsize' => 3,
            'stretchtext' => 4
        );
    }


    private function htmlStyles(){
        $textSize   = config('labels.sizeConfig.'.$this->resolution.'.fontSize');
        $priceSize  = $textSize+1;
        return '
            <style>
                .title {
                    font-family: "Roboto Mono", monospace;
                    font-size: '.$textSize.'vw;
                    text-align: center;
                    margin: 0;
                    padding: 0;
                    line-height: 0;
                    margin-bottom: -10px
                    width: 100%;
                    color: #131313;
                }                
                .sku {
                    font-family: "Roboto Mono", monospace;
                    font-size: '.$textSize.'vw;
                    text-align: center;
                    margin: 0;
                    padding: 0;
                    line-height: 0;
                    margin-bottom: -10px
                    width: 70%;
                    color: #666666;
                }
                .price {
                    width: 100%;
                    font-family: "Roboto Mono", monospace;
                    font-weight: bold;
                    font-size: '.$priceSize.'vw;
                    text-align: center;
                    margin: 0;
                    padding: 0;
                    line-height: 0;
                    color: #131313;
                }
            </style>
            ';
    }


    private function htmlStylesA4(){
        $textSize   = config('labels.sizeConfig.'.$this->resolution.'.fontSize');
        $priceSize  = $textSize+1;
        return '
            <style>
                .title {
                    font-family: "Roboto Mono", monospace;
                    font-size: '.$textSize.'vw;
                    line-height: 1.3;
                    text-align: center;
                    margin: 0;
                    padding: 0;
                    color: #131313;
                }                
                .sku {
                    color: #666666;
                    font-family: "Roboto Mono", monospace;
                    font-size: '.$textSize.'vw;
                    line-height: 1.3;
                    text-align: center;
                    margin: 0;
                    padding: 0;
                }
                .price {
                    width: 100%;
                    font-family: "Roboto Mono", monospace;
                    font-weight: bold;
                    font-size: '.$priceSize.'vw;
                    line-height: 1.3;
                    text-align: center;
                    padding: 0;
                    color: #131313;
                    margin-bottom: 10px;
                }
                .labelBorder {
                    border: 1px solid #f2f2f2;
                }
                .noSpacing {
                    margin:0; 
                    padding: 0; 
                    line-height: 0;
                }
            </style>
            ';
    }


    private function sanatize($product){
        $barcodeOptions = config('labels.barcodeOptions.'.$this->barcodeType);
        $decimals = $this->userConfig->getImportDecimals();

        $barcodeCount = strlen($product['barcode'] ?? null);
        
        if($barcodeCount != 0){
            if($this->barcodeType == config('labels.barcodes')[0]) {
                if($barcodeCount > $barcodeOptions['length']) unset($product['barcode']);
            }
            
            if($this->barcodeType != config('labels.barcodes')[0]) {
                if(is_numeric($product['barcode']) && $barcodeCount == $barcodeOptions['length']) 
                    $product['barcode']= mb_substr($product['barcode'],0, -1);

                if(!is_numeric($product['barcode']) || $barcodeCount > $barcodeOptions['length']) unset($product['barcode']);
            }
        }
   

        if($product['name'] ?? null) $product['name'] = mb_substr($product['name'], 0, config('labels.sizeConfig.'.$this->resolution.'.textLength'),'UTF-8') ;
        if($product['code'] ?? null) $product['code'] = mb_substr($product['code'], 0, config('labels.sizeConfig.'.$this->resolution.'.textLength'), 'UTF-8');

        if(isset($product['price'])) $product['price'] = number_format($product['price'], $decimals, ',', '.');
        
        return $product;
    }
    
    private function exportCsv($data) {
        
        $labels = [];
        $name = 0;
        $barcode = 0;
        $code = 0;
        $symbol = 0;
        $price = 0;

        foreach($data as $row) {

            //Ordenamiento
            if (isset($row['name'])) {
                $label['name'] = $row['name'];
                $name = 1;
            } else {
                $label['name'] = null;
            }
            
            if (isset($row['barcode'])) {
                $label['barcode'] = $row['barcode'];
                $barcode = 1;
            } else {
                $label['barcode'] = null;
            }
            
            if (isset($row['code'])) {
                $label['code'] = $row['code'];
                $code = 1;
            } else {
                $label['code'] = null;
            }
            
            if (isset($row['price']) && isset($row['currencySymbol'])) {
                $label['currencySymbol'] = $row['currencySymbol'];
                $symbol = 1;
            } else {
                $label['currencySymbol'] = null;
            }

            if (isset($row['price'])) {
                $label['price'] = number_format($row['price'], (int)$this->userConfig->getImportDecimals(), '.', '');
                $price = 1;
            } else {
                $label['price'] = null;
            }

            for ($i = 1; $i <= $this->quantity; $i++) {
                $labels[] = $label;
            }

        }
        
        //Se eliminan valores nulos
        foreach($labels as $key => $label) {
            if(!$name) unset($labels[$key]['name']);
            if(!$barcode) unset($labels[$key]['barcode']);
            if(!$code) unset($labels[$key]['code']);
            if(!$symbol) unset($labels[$key]['currencySymbol']);
            if(!$price) unset($labels[$key]['price']);
        }

        return Excel::download(new LabelExport($labels), 'labels.csv');

    }

}