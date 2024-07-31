<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Carbon\Carbon;

class BudgetExport implements FromCollection, WithHeadings, WithEvents, WithStyles, ShouldAutoSize
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $this->makeRows($data);
    }

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            "Numero",
            "Razon Social",
            "Fecha",
            "Estado",
            "Nombre",
            "Fecha Validez",
            "Forma De Pago",
            "Observaciones",
            "Moneda",
            "Total",
            "Usuario Alta",
            "Usuario Modifica",
            "Vendedor"
        ];
    }
    
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $lastRow = $event->sheet->getHighestRow(); //Cantidad de filas de todo el documento
                $event->sheet->setAutoFilter("A1:M{$lastRow}"); //Filtro dinamico
            },
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        return [
            //Aplica estilo al rango de celdas del encabezado
            'A1:M1' => [
                //'autosize' => true, //Ajusta las columnas al tamano de la celda
                'font' => [
                    'color' => ['rgb' => 'FFFFFF'] //Color de las letras del encabezado
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => '4F81BD'] //Color del encabezado
                ],
            ],
        ];
    }
    
    private function makeRows($data){
        
        $rows = [];

        foreach($data as $row){
            //dd($row);
            $dataRow['numero'] =  $row->Numero;
            $dataRow['razon'] =  strtoupper($row->person->RazonSocial);
            $dataRow['fecha'] =  $row->FechaAlta->format('d/m/Y');
            $dataRow['estado'] =  config('budget.' . $row->Estado);
            $dataRow['nombre'] =  $row->Nombre;
            $dataRow['validez'] =  $row->FechaValidez->format('d/m/Y');
            $dataRow['pago'] =  $row->saleCondition->Nombre;
            $dataRow['observaciones'] =  $row->Observaciones;
            $dataRow['moneda'] =  $row->currency->currencybase->CodigoMoneda;
            $dataRow['total'] =  $row->ImporteTotalNeto;
            $dataRow['alta'] =  $row->UsuarioAlta;
            $dataRow['modifica'] =  $row->UsuarioModifica;
            $dataRow['vendedor'] =  $row->seller->Email ?? null;

            $rows[] = $dataRow;
        }

        return $rows;
    }

}