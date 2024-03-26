<?php

namespace App\Repositories\Mssql;
use TCPDF;


class LabelRepository
{
    protected \TCPDF $pdf;
    private string $barcodeType;
    private string $orientation;
    private int $quantity;

    private int $width;
    private int $height;

    private array $style;

    function __construct(){
        $this->pdf = new TCPDF();

        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->setAutoPageBreak(true,0);
    }


    public function makePDF($payload){
        $this->barcodeType = $payload['barcodeFormat'];
        $this->quantity = $payload['labelQuantity'];

        $this->style = $this->createStyle();

        $this->width    = $payload['labelSize']['width'];
        $this->height   = $payload['labelSize']['height'];

         match($payload['printer']){
            'Etiquetas' => $this->labelPdf($payload),
            default => $this->defaultPdf($payload),
         };        

        return $this->pdf->Output('', 'S');
    }


    private function labelPdf($payload){
        list($this->width, $this->height) = [$this->height, $this->width];
        $barcodeOptions = $this->barcodeLengths($this->barcodeType);
        $this->orientation = 'L';

        $resolution = $this->height.'x'. $this->width;
        $fontSize   = config('labels.sizeConfig.'.$resolution);

        $this->pdf->setFont('helvetica', '' , $fontSize);

        foreach ($payload['dataField'] as $product) {

            $barcodeCount = strlen($product['barcode']);
            
            if($barcodeCount != 0){
                if($this->barcodeType == config('labels.barcodes')[0]) {
                    if($barcodeCount > $barcodeOptions['length']) unset($product['barcode']);
                }
                
                if($this->barcodeType != config('labels.barcodes')[0]) {
                    if(!is_integer($product['barcode']) || $barcodeCount > $barcodeOptions['length']) unset($product['barcode']);
                }
            }

            if($product['name']) $product['name'] = substr($product['name'], 0, config('labels.sizeConfig.string'));
            if($product['code']) $product['code'] = substr($product['code'], 0, config('labels.sizeConfig.string'));

            if($product['price']) $product['price'] = number_format($product['price'], 2, ',', '.');
            
            $this->makeLabel($product);
        }        
    }

    
    private function labelPage($size){
        $this->pdf->AddPage('L', $size);
    }


    private function makeLabel($product){
        if ($this->orientation == 'L'){
            for ($i=0; $i < $this->quantity ; $i++){
                $this->labelPage([$this->height, $this->width]);

                $txt    = $product['name']  ? $product['name']  ."\n"   : null;
                $txt   .= $product['code']  ? $product['code']  ."\n"   : null;

                if ($product['price']){
                    $symbol = $product['currencySymbol'] ? $product['currencySymbol']." " : '$ ';                
                    $txt   .= $symbol.$product['price']."\n"; 
                }

                
                $this->pdf->MultiCell(0, 0, $txt, 0, 'C', false, 1, null, 1, true, 0, false, false, false, 'T');
                
                if (isset($product['barcode'])) {
                    $this->pdf->write1DBarcode($product['barcode'], $this->barcodeType, null, null, $this->height, null, 0.4, $this->style, 'B');
                }
  
            }
        }
                
    }


    private function createStyle() {
        // Define barcode style
        return array(
            'position' => 'C',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => false, //Ajusta el width al tamano del barcode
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


    private function defaultPDF($payload){
        $this->pdf->AddPage();
    }

    private function barcodeLengths($format) {
        return match($format) {
             'C128'  => config('labels.barcodeOptions.C128'),
             'EAN8'  => config('labels.barcodeOptions.EAN8'),
             'EAN13' => config('labels.barcodeOptions.EAN13'),
             'UPC'   => config('labels.barcodeOptions.UPC')
         };
    }
}