<?php

namespace App\Exports;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReceiptDetailedExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithEvents
{
    public function __construct(private readonly Collection $receipts)
    {
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return collect($this->makeRows($this->receipts));
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $lastRow = $event->sheet->getHighestRow();
                $event->sheet->setAutoFilter("A1:AL{$lastRow}");
            },
        ];
    }

    public function headings(): array
    {
        return [
            'Razon Social',
            'Tipo Doc',
            'Documento',
            'Email',
            'Provincia',
            'Ciudad',
            'Domicilio',
            'CP',
            'Telefono',
            'Fecha',
            'Fecha Serv Desde',
            'Fecha Serv Hasta',
            'Fecha Vencimiento',
            'Tipo',
            'Modo',
            'Numero',
            'Moneda',
            'Importe',
            'Total Fact',
            'Saldo',
            'Codigo',
            'Producto',
            'Cuenta Contable',
            'Cantidad',
            'Precio Unitario',
            'SubTotal',
            'Bonificacion',
            'SubTotal Bonif',
            'Iva',
            'Deposito',
            'Condicion Venta',
            'Observaciones',
            'Observaciones Afip',
            'Integracion',
            'ID Venta Integracion',
            'Origen',
            'Vendedor',
            'Fecha Alta',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '87CEEB'],
                ],
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => Color::COLOR_WHITE],
                ],
            ],
        ];
    }

    private function makeRows(Collection $receipts): array
    {
        return $receipts->map(function ($receipt) {
            return $receipt->receiptDetails->map(function ($detail) {
                $subtotal = $detail->Cantidad * $detail->PrecioUnitario;
                $subTotalBonus = ($detail->PrecioUnitario * (1 - $detail->Bonificacion / 100)) * $detail->Cantidad;
                return [
                    $detail->receipt->person->NombreFantansia ?? $detail->receipt->person->RazonSocial,
                    $detail->receipt->TipoDocumento,
                    $detail->receipt->NroDocumento,
                    $detail->receipt->Email,
                    $detail->receipt->person->province->Nombre ?? '',
                    $detail->receipt->person->city->Nombre ?? '',
                    $detail->receipt->person->Domicilio ?? '',
                    $detail->receipt->person->CodigoPostal ?? '',
                    $detail->receipt->person->Telefono ?? '',
                    $detail->receipt->FechaComprobante->format('d/m/Y'),
                    $detail->receipt->FechaServDesde ? $detail->receipt->FechaServDesde->format('d/m/Y') : '',
                    $detail->receipt->FechaServHasta ? $detail->receipt->FechaServHasta->format('d/m/Y') : '',
                    $detail->receipt->FechaVencimiento->format('d/m/Y'),
                    $detail->receipt->Tipo,
                    ModeTypeEnum::E->equals($detail->receipt->Modo) ? 'Electrónica' : (ModeTypeEnum::T->equals($detail->receipt->Modo) ? 'Talonario' : 'Otro'),
                    str_pad($detail->receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT) . '-' . str_pad($detail->receipt->Numero, 8, '0', STR_PAD_LEFT),
                    $detail->receipt->currency->currencybase->CodigoMoneda,
                    ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$detail->receipt->ImporteTotalNeto : $detail->receipt->ImporteTotalNeto,
                    ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$detail->receipt->ImporteTotalBruto : $detail->receipt->ImporteTotalBruto,
                    ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$detail->receipt->Saldo : $detail->receipt->Saldo,
                    $detail->conceptModel->Codigo ?? '',
                    $detail->concept,
                    $detail->accountPlan?->Codigo ?? '',
                    ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$detail->Cantidad : $detail->Cantidad,
                    ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$detail->PrecioUnitario : $detail->PrecioUnitario,
                    ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$subtotal : $subtotal,
                    $detail->Bonificacion,
                    $detail->Bonificacion > 0 ? (ReceiptTypeEnum::isCreditNote($detail->receipt->Tipo) ? -$subTotalBonus : $subTotalBonus) : 0,
                    $detail->iva,
                    $detail->receipt->inventory?->Nombre ?? '',
                    $detail->receipt->saleCondition?->Nombre ?? '',
                    $detail->receipt->Observaciones,
                    $detail->receipt->ObservacionesAfip,
                    $detail->receipt->integration?->Tipo ?? '',
                    $detail->receipt->IDVentaIntegracion ?? '',
                    $detail->receipt->originPos?->Descripcion ?? '',
                    $detail->receipt->seller?->Email ?? '',
                    $detail->receipt->FechaAlta->format('d/m/Y'),
                ];
            })->toArray();
        })->toArray();
    }
}
