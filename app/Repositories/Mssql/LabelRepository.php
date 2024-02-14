<?php

namespace App\Repositories\Mssql;
use TCPDF;


class LabelRepository
{
    protected \TCPDF $pdf;
    private string $barcodeType;
    private string $orientation;
    private int $quantity;

    private int $horizontal;
    private int $vertical;

    function __construct(){
        $this->pdf = new TCPDF();

        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->setAutoPageBreak(true,2);
    }

    public function makePDF($payload){
        $this->barcodeType = config('labels.barcodes.'.$payload['barcodeFormat']);
        $this->quantity = $payload['labelQuantity'];

        $this->horizontal   = $payload['labelSize'][0];
        $this->vertical     = $payload['labelSize'][1];

         match($payload['printer']){
            'Etiquetas' => $this->labelPdf($payload),
            default => $this->defaultPdf($payload),
         };        

        return $this->pdf->Output('etiqueta.pdf', 'D');
    }


    private function labelPdf($payload){
        $this->pdf->AddPage('L', $payload['labelSize']);

        list($this->horizontal, $this->vertical) = [$this->vertical, $this->horizontal];
        $this->orientation = 'L';

        foreach ($payload['dataField'] as $product) {
            $this->makeLabel($product);
        }
        
    }


    private function makeLabel($product){
        if ($this->orientation == 'L'){

            for ($i=0; $i < $this->quantity ; $i++){
                if ($product['barcode'])$this->createBarcode($product['barcode']);
                
                if ($product['name']) $this->createMultiCell($product['name']);

                if ($product['code']) $this->createMultiCell($product['code']);

                if ($product['price']) $this->createMultiCell($product['price']);
            }
        }
                
    }


    private function createMultiCell($txt){
        $this->pdf->setFontSize(12);
        $this->pdf->MultiCell(
            0,
            0,
            $txt,
            0,
            'C',
            false,
            1,
            ($this->horizontal / 2),
            (( 1 / $this->vertical) * 100),
            false,
            1,
            false,
            true,
            ($this->horizontal / 2),
            'T',
            true            
        );

        $this->pdf->Ln();
    }


    private function createBarcode($barcode){
        $style =[
            'position' => '',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => false,
            'cellfitalign' => '',
            'border' => false,
            'hpadding' => 'auto',
            'vpadding' => 'auto',
            'fgcolor' => array(0,0,0),
            'bgcolor' => false, //array(255,255,255),
            'text' => true,
            'font' => 'helvetica',
            'fontsize' => 3,
            'stretchtext' => 4
        ];


        return $this->pdf->write1DBarcode(
            $barcode,
            $this->barcodeType,
            null,
            null,
            null,
            null,
            0.4,
            $style,
        );
    }


    private function defaultPDF($payload){
        $this->pdf->AddPage();
    }

}