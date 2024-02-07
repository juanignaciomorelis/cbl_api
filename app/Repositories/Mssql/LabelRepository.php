<?php

namespace App\Repositories\Mssql;
use TCPDF;


class LabelRepository
{
    protected \TCPDF $pdf;

    function __construct(){
        $this->pdf = 
        //new TCPDF();
        new TCPDF('L', 'mm', [64 , 32], true, 'UTF-8', false);

        $this->pdf->SetDefaultMonospacedFont('times');
        //$this->pdf->SetFontSize(20);
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->setAutoPageBreak(true,0);
    }

    public function createPDF($payload){
        //Todo se optiene del get de conceptos
        $name = 'Etiquetita-Dibu';
        $price = '$' . 200;
        $sku = 'SKU-DEL-PRODUCTO';
        $codigoDeBarras = 'SoyUnCodigoDeBarras';

        //Configuración del usuario 
        $codes = [
            ''
        ];
        $labelWidth = 57;
        $labeltaHeight = 32;

        $pdf = $this->pdf;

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

        //$pdf->setPageFormat([64,32],'P');
        for ($i=0; $i < 3; $i++) { 
            $pdf->AddPage('L', [32,64]);
            $pdf->setFont('times','',5);

            $pdf->MultiCell(
                0, //Ancho
                5, // Alto
                $name.$i, //Texto
                0, // Borde
                'C',// Alineacion
                false, // Rellenado
                1, //LN?
                0,//Posicion X
                0,//Posicion Y
                false, // reseth? 
                0, // stretch?
                false, // isHtml
                false, //autopadding
                5, //max alto
                'M', // ¿Valing?
                true, //fitcell?
            );            
            $pdf->MultiCell(
                0, //Ancho
                5, // Alto
                $price.$i, //Texto
                0, // Borde
                'C',// Alineacion
                false, // Rellenado
                1, //LN?
                0,//Posicion X
                3,//Posicion Y
                true, // reseth? 
                0, // stretch?
                false, // isHtml
                false, //autopadding
                5, //max alto
                'M', // ¿Valing?
                true, //fitcell?
            );
            $pdf->MultiCell(
                0, //Ancho
                5, // Alto
                $sku.$i, //Texto
                0, // Borde
                'C',// Alineacion
                false, // Rellenado
                1, //LN?
                0,//Posicion X
                5,//Posicion Y
                true, // reseth? 
                0, // stretch?
                false, // isHtml
                false, //autopadding
                5, //max alto
                'M', // ¿Valing?
                true, //fitcell?
            );

            $pdf->Ln();
            $pdf->write1DBarcode(
                $codigoDeBarras, //texto
                'C128', //tipo
                0, //Posicion X
                10, // Posicion Y
                0, // Ancho
                0, // Alto
                0.4, //Resolucion 
                $style, //Estilo
                'T' //Alineacion
            );

            //$pdf->Ln();
        }


        /*
        $posX = 10;
        $posY = 10;


        // Dibujar un recuadro alrededor de la etiqueta
        $pdf->Rect($posX, $posY, $labelWidth, $labeltaHeight);

        $pdf->SetFont('helvetica', '', 10);
        $pdf->MultiCell(0, 10, 'Nombre: ' . $name, 0, 'L');
        $pdf->MultiCell(0, 10, 'Precio: ' . $price, 0, 'L');
        $pdf->MultiCell(0, 10, 'SKU: ' . $sku, 0, 'L');
        $pdf->write1DBarcode($codigoDeBarras, 'C128', $posX, $posY+25, 20, 0.4, array('position' => 'L'));
        */

        $pdfOutput = $pdf->Output('etiqueta.pdf', 'D');
    

        return $pdfOutput;
    }

    private function calculatePDF($pageSize){
        
    }

}