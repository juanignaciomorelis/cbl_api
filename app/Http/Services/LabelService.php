<?php

namespace App\Http\Services;

use TCPDF;

use App\Exceptions\ContabiliumException;
use Illuminate\Support\Str;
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
        
        if($payload['printer'] == 'CSV') return $this->exportCsv($payload['labelQuantity'], $payload['dataField']);

        $this->width    = $payload['labelSize']['width'];
        $this->height   = $payload['labelSize']['height'];
        $this->resolution   = $this->width.'x'.$this->height;
        
        if(!config('labels.sizeConfig.'.$this->resolution))throw new ContabiliumException("LABEL_SIZE_NOT_FOUND");

        $this->setLabelConfig($payload);

        $this->barcodeType = $payload['barcodeFormat'];
        $this->quantity = $payload['labelQuantity'];


        match($payload['printer']){
           'Etiquetas' => $this->labelPdf($payload),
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
    
    public function exportCsv($quantity, $data) {
        
        $labels = [];
        
        foreach($data as $row) {
            
            //Ordenamiento
            $label['name'] = $row['name'];
            $label['barcode'] = $row['barcode'];
            $label['code'] = $row['code'];
            $label['price'] = $row['price'];
            
            for ($i = 1; $i <= $quantity; $i++) {
                $labels[] = $label;
            }
        }
        
        return Excel::download(new LabelExport($labels), 'users.csv');
    }
}