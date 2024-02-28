<?php

namespace App\Http\Services;

use TCPDF;
Use App\Repositories\Mssql\LabelRepository;

class LabelService extends Service
{
    protected \TCPDF $pdf;

    function __construct(public LabelRepository $label){
    }

    public function store($payload){
        return $this->label->makePDF($payload);
    }
    
    /*
    public function create($payload) {
        $this->createPage();
        
        foreach($payload['dataField'] as $concept){
            $label = $this->createLabel($concept);
        }
        
        return $this->pdf->Output('', 'S');
    }
        
    private function createLabel($concept) {
        $style = $this->createStyle();
        
        $width = 64;
        $height = 0;
        // CODE 128 AUTO
        //$this->pdf->Cell(0, 0, 'CODE 128 AUTO', 0, 1);
        //$this->pdf->write1DBarcode('CODE 128 AUTO', 'C128', '', '', '', 18, 0.4, $style, 'N');
        
        //PROBAR CON: $pdf->writeHTMLCell(80, '', '', $y, $left_column, 1, 0, 1, true, 'J', true); https://tcpdf.org/examples/example_007/
        
        $this->pdf->MultiCell($width, $height, $concept['name'], 1, '', 0, 1, '', '', true);
        $this->pdf->MultiCell($width, $height, $concept['code'], 1, '', 0, 1, '', '', true);
        $this->pdf->MultiCell($width, $height, '$' . $concept['price'], 1, '', 0, 1, '', '', true);
        $style['position'] = 'L';
        $this->pdf->write1DBarcode($concept['barcode'], 'C128', '', '', $width, $height, 0.4, $style, 'N');
        
        $this->pdf->Ln();
    }
    
    private function createPage() {
        // add a page
        return $this->pdf->AddPage();
    }
    
    private function createStyle() {
        // define barcode style
        return array(
            'position' => '',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => false, //Ajusta el width al tamano del barcode
            'cellfitalign' => '',
            'border' => true, //Borde
            'hpadding' => 'auto',
            'vpadding' => 'auto',
            'fgcolor' => array(0,0,0),
            'bgcolor' => false, //array(255,255,255),
            'text' => true,
            'font' => 'helvetica',
            'fontsize' => 8,
            'stretchtext' => 4
        );
    }
    */
}