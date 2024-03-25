<?php

namespace App\Http\Services;

use PDF; //composer require barryvdh/laravel-dompdf
use Picqer\Barcode\BarcodeGeneratorPNG; //https://github.com/picqer/php-barcode-generator

class LabelService extends Service
{
    //TODO: Limitar cantidad de caracteres para titulo y barcode
    //convertir price number => money ex: 1000.02 => 1.000,02
    
    private $generator;
    private $labelsWithBarcode;
    
    public function __construct(){
        $this->generator = new BarcodeGeneratorPNG();
    }
    
    public function createLabel($request) {   

        $labels = $request->labels;
        $labelsWithBarcode = [];
        
        foreach($labels as $id => $label) {

            if($label['barcode']) $label['barcodeImage'] = $this->generateBarCode($label['barcode'], $request->barcodeFormat);

            if($label['name']) $label['name'] = substr($label['name'], 0, config('labels.labelChar.size'));
            if($label['code']) $label['code'] = substr($label['code'], 0, config('labels.labelChar.size'));
            if($label['price']) {
                $label['code'] = substr($label['code'], 0, config('labels.labelChar.size'));
                $label['price'] = number_format($label['price'], 2, ',', '.');
            }
            if($label['barcode']) $label['barcode'] = substr($label['barcode'], 0, config('labels.labelChar.size'));

            if ($request->labelQuantity > 1)
                $this->multipleLabel($request->labelQuantity, $label);
            else
                $this->labelsWithBarcode[] = $label;

        }

        $data = [
            'labels' => $this->labelsWithBarcode
        ];
        
        $labelSize = $request->labelSize['width'] . 'x' . $request->labelSize['height'];
        
        if ($request->printer == 'Etiquetas') {
            $pdf = match($labelSize) {
                '57x32' => PDF::loadView(config('labels.labelSize.57x32.view.etiquetas.name'), $data)->setPaper([0, 0, config('labels.labelSize.57x32.width'), config('labels.labelSize.57x32.height')], config('labels.labelSize.57x32.type')), //mm to pt,
                '40x25' => PDF::loadView(config('labels.labelSize.40x25.view.etiquetas.name'), $data)->setPaper([0, 0, config('labels.labelSize.40x25.width'), config('labels.labelSize.40x25.height')], config('labels.labelSize.40x25.type')), //mm to pt,
                '31x22' => PDF::loadView(config('labels.labelSize.31x22.view.etiquetas.name'), $data)->setPaper([0, 0, config('labels.labelSize.31x22.width'), config('labels.labelSize.31x22.height')], config('labels.labelSize.31x22.type')) //mm to pt,
            };
        }
        
        if ($request->printer == 'A4') { //A4
            $pdf = match($labelSize) {
                '57x32' => PDF::loadView(config('labels.labelSize.57x32.view.a4.name'), $data)->setPaper('A4', config('labels.labelSize.57x32.type')), //mm to pt,
                '40x25' => PDF::loadView(config('labels.labelSize.40x25.view.a4.name'), $data)->setPaper('A4', config('labels.labelSize.57x32.type')),
                '31x22' => PDF::loadView(config('labels.labelSize.31x22.view.a4.name'), $data)->setPaper('A4', config('labels.labelSize.57x32.type'))
            };
        }
        
        if ($request->printer == 'CSV') {
            //
        }

        // Return the PDF as a response or save it to a file
        return $pdf->stream();
    }
    
    private function generateBarCode($barCode, $type) {
        
        $types = config('labels.barcodes');
        
        return match($type){
            $types[0] => base64_encode($this->generator->getBarcode($barCode, $this->generator::TYPE_CODE_128)),
            $types[1] => base64_encode($this->generator->getBarcode($barCode, $this->generator::TYPE_EAN_8)),
            $types[2] => base64_encode($this->generator->getBarcode($barCode, $this->generator::TYPE_EAN_13)),
            $types[3] => base64_encode($this->generator->getBarcode($barCode, $this->generator::TYPE_UPC_A))
        };

    }
    
    private function multipleLabel($quantity, $label) {

        for ($i = 1; $i <= $quantity; $i++) {
            $this->labelsWithBarcode[] = $label;
        }

    }
}