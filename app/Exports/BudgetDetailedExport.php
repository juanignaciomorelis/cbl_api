<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Carbon\Carbon;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;


class BudgetDetailedExport implements FromCollection, WithHeadings, WithEvents, WithStyles, ShouldAutoSize
{
    protected $data;

    public function __construct($data, $userDecimals)
    {
        $this->data = $this->makeRows($data, $userDecimals);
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
            "codigo",
            "producto",
            "cantidad",
            "Precio Unitario",
            "bonificacion",
            "iva",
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
                $event->sheet->setAutoFilter("A1:S{$lastRow}"); //Filtro dinamico
            },
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('N:N')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        return [
            //Aplica estilo al rango de celdas del encabezado
            'A1:S1' => [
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

  
    private function makeRows($query, $userDecimals)
    {
        $rows = [];

        foreach($query as $budget){

            foreach($budget->budgetDetails as $item){
                $budgetItem['numero'] = $budget->Numero;
                $budgetItem['razon'] = strtoupper($budget->person->RazonSocial);
                $budgetItem['fecha'] =  $budget->FechaAlta->format('d/m/Y');
                $budgetItem['estado'] =  config('budget.state.' . $budget->Estado);
                $budgetItem['nombre'] =  $budget->Nombre;
                $budgetItem['validez'] =  $budget->FechaValidez->format('d/m/Y');
                $budgetItem['pago'] =  $budget->saleCondition->Nombre;
                $budgetItem['observaciones'] =  $budget->Observaciones;
                $budgetItem['moneda'] =  $budget->currency->currencybase->CodigoMoneda;
                $budgetItem['total'] =  round($budget->ImporteTotalNeto, 2);
                $budgetItem['codigo'] = $item->concept->Codigo ?? null;
                $budgetItem['producto'] = $item->Concepto;
                $budgetItem['cantidad'] = round($item->Cantidad, $userDecimals);
                $budgetItem['PrecioUnitario'] = round($item->PrecioUnitario, $userDecimals);
                $budgetItem['bonificacion'] = round($item->Bonificacion, 2);
                $budgetItem['iva'] = "$item->Iva";
                $budgetItem['alta'] =  $budget->UsuarioAlta;
                $budgetItem['modifica'] =  $budget->UsuarioModifica;
                $budgetItem['vendedor'] =  $budget->seller->Email ?? null;
                
                $rows[] = $budgetItem;
            }

        }

        return $rows;
    }

}