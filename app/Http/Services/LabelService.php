<?php

namespace App\Http\Services;

use TCPDF;
//use App\Repositories\Mssql\LabelRepository;

class LabelService extends Service
{
    protected \TCPDF $pdf;
    private $printer;
    //function __construct(public LabelRepository $label){
    function __construct(){
        // create new PDF document
        $this->pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information
        $this->pdf->SetCreator(PDF_CREATOR);
        $this->pdf->SetAuthor('Maximiliano Villanueva');
        $this->pdf->SetTitle('CBL Labels example');
        $this->pdf->SetSubject('TCPDF Label examples');
        $this->pdf->SetKeywords('TCPDF, PDF, example, test, guide');

        // set default header data
        //$this->pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE.' 027', PDF_HEADER_STRING);

        // set header and footer fonts
        $this->pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
        $this->pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

        // set default monospaced font
        $this->pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // set margins
        $this->pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $this->pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $this->pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // set auto page breaks
        $this->pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // set image scale factor
        $this->pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        
        // set font
        $this->pdf->SetFont('helvetica', '', 11);
    }

    public function store($payload){
        return $this->label->makePDF($payload);
    }
    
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
}