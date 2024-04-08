<?php

namespace App\Http\Services;

use TCPDF;

use App\Exceptions\ContabiliumException;
use Illuminate\Support\Str;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Providers\Addons\Facades\JWTAuth;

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
        $this->width    = $payload['labelSize']['width'];
        $this->height   = $payload['labelSize']['height'];
        $this->resolution   = $this->width.'x'.$this->height;
        
        if(!config('labels.sizeConfig.'.$this->resolution))throw new ContabiliumException("LABEL_SIZE_NOT_FOUND");

        $this->setLabelConfig($payload);

        $this->barcodeType = $payload['barcodeFormat'];
        $this->quantity = $payload['labelQuantity'];


        match($payload['printer']){
           'Etiquetas' => $this->labelPdf($payload),
           'A4' => $this->A4pdf($payload),
           default => $this->defaultPdf($payload),
        };        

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
            "barcodeFormat" => $payload['barcodeFormat'],
            "labelSize" => $payload['labelSize']['width'].'x'.$payload['labelSize']['height'],
            "labelQuantity" => $payload['labelQuantity'],
            "dataField" => $fields,
        ];

        if (!$this->userConfig->getUserLabelConfig()) $this->userConfig->saveLabelConfig(json_encode($json));
        if ($this->userConfig->getUserLabelConfig()) $this->userConfig->updateLabelConfig(json_encode($json));
    }


    private function labelPdf($payload){
        $this->style = $this->barcodeStyle();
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
        $style = $this->htmlStyles();
        $totalProducts = count($duplicatedProducts);

        $labelHeight = $this->height === 32 ? 91 : ($this->height === 25 ? 71 : ($this->height === 22 ? 62 : 91));
        $labelWidth = $this->height === 32 ? 162 : ($this->height === 25 ? 113.4 : ($this->height === 22 ? 88 : 162));
        $cellSpacing = $this->height === 32 ? 25 : ($this->height === 25 ? 26 : ($this->height === 22 ? 25 : 25));
        
        $totalCols = $this->height === 32 ? 3 : ($this->height === 25 ? 4 : ($this->height === 22 ? 5 : 3));
        $totalRows = $this->height === 32 ? 21 : ($this->height === 25 ? 32 : ($this->height === 22 ? 45 : 21));
        $spaceRowHeight = $this->height === 32 ? 0 : ($this->height === 25 ? 5 : ($this->height === 22 ? 22 : 0));
        
        if ($productCount % $totalRows == 0 || $productCount == 0) $this->pdf->AddPage('P', 'A4'); 
        foreach ($duplicatedProducts as $product){
            $product = $this->sanatize($product);

            if ($productCount % $totalRows == 0 || $productCount == 0 || $totalProducts == $productCount) $html .= '<table cellspacing="' . $cellSpacing . '" cellpadding="0" width="100%">';
            if ($productCount % $totalCols == 0) $html .= '<tr>';
            
            $html .= '<td class="labelBorder" width="' . $labelWidth . '" height="' . $labelHeight . '">';
            $html .= $this->makeLabel($product);
            $html .= '</td>';

            $productCount++;
            if ($productCount % $totalCols == 0 || $productCount == $totalProducts) $html .= '</tr>';
            if ($productCount % $totalRows == 0 && $this->height !== 32) $html .= '<tr> <td height="' .$spaceRowHeight . '" colspan="' . $totalCols . '"></td></tr>';
            if ($productCount % $totalRows == 0 || $productCount == $totalProducts) $html .= '</table>';
        }

        if ($productCount % $totalRows == 0 || $productCount == 0 || $totalProducts == $productCount) $this->pdf->writeHTML($style.$html, true, false, true, false, '');
    }


    private function makeLabel($product){
        if ($this->orientation == 'L') {
            for ($i = 0; $i < $this->quantity; $i++) {
                $this->pdf->AddPage('L', [$this->height, $this->width]);
        
                $style = $this->htmlStyles();;
                $html = '';
                if(isset($product['name'])) $html .= '<p class="title" margin="0">' . $product['name'] . '</p>';
                if(isset($product['code'])) $html .= '<p class="sku" margin="0">' . $product['code'] . '</p>';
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
        
            $barcodeHeight = $this->height === 32 ? 14 : ($this->height === 25 ? 10 : ($this->height === 22 ? 10 : 0));
            $topSpace = 10;
            $cellSpace = $this->height === 32 ? 4 : ($this->height === 25 ? 3 : ($this->height === 22 ? 2 : 0));
            $topSpace += isset($product['code']) ? 0 : $cellSpace;
            $topSpace += isset($product['name']) ? 0 : $cellSpace;
            $topSpace += isset($product['price']) ? 0 : $cellSpace;
            $topSpace += isset($product['barcode']) ? 0 :  $barcodeHeight + 3;

            if ($isExist)$html = '<table><tr><td class="noSpacing" height="' . $topSpace . '"></td></tr><tr><td class="item">';

            if (isset($product['name'])) $html .= '<table><tr><td><p class="title" margin="0">' . $product['name'] . '</p></td></tr></table>';
            if (isset($product['code'])) $html .= '<table><tr><td><p class="sku" margin="0">' . $product['code'] . '</p></td></tr></table>';
            if (isset($product['price'])) $html .= '<table><tr><td><p class="price" margin="0">' . $product['currencySymbol'] . $product['price'] . '</p></td></tr></table>';
            
            if (isset($product['barcode'])){
                $data = $this->pdf->serializeTCPDFtagParameters([$product['barcode'], $this->barcodeType, '', '', '', $barcodeHeight, 0.9, $this->style, 'T']);
                if ($isExist)$html .= '<table><tr><td class="noSpacing" height="3"></td></tr></table>';
                $html .= '<tcpdf method="write1DBarcode" params="'.$data.'" />';                
            } 
          
            if ($isExist)$html .=  '</td></tr></table>';

            return $html;
        }
    }


    private function defaultPDF($payload){
        $this->pdf->AddPage();
    }


    private function barcodeStyle() {
        // Define barcode style
        return array(
            'position' => 'C',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => true, //Ajusta el width al tamano del barcode
            'cellfitalign' => 'C',
            'border' => false, //Borde
            'hpadding' => 'auto',
            'vpadding' => 'auto',
            'fgcolor' => array(0,0,0),
            'bgcolor' => false, //array(255,255,255),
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
}