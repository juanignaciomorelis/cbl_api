<?php

namespace App\Exports;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Models\Usuario;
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

class ReceiptExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithEvents
{

    public function __construct(
        private readonly Collection $receipts,
        private readonly Usuario    $user,
        private readonly string     $country,
        private readonly string     $email,
    )
    {
    }


    public function collection()
    {
        return collect($this->makeRows($this->receipts));
    }

    public function headings(): array
    {
        return [
            'Fecha',
            'Fecha Serv Desde',
            'Fecha Serv Hasta',
            'Fecha Vencimiento',
            'Tipo',
            'Modo',
            'Número',
            'Razón Social',
            'Tipo Doc',
            'Documento',
            'Teléfono',
            'Email',
            'Domicilio',
            'CP',
            'Ciudad',
            'Provincia',
            'Depósito ',
            'Condicion Venta',
            'Moneda',
            'Importe',
            'Total Iva',
            'Total Percepciones',
            'Total Fact',
            'Saldo',
            'Observaciones',
            'Observaciones Afip',
            'Integración',
            'ID Venta Integración',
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

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $lastRow = $event->sheet->getHighestRow();
                $event->sheet->setAutoFilter("A1:AE{$lastRow}");
            },
        ];
    }

    private function makeRows(Collection $receipts): array
    {
        $factory = ReceiptStrategyFactory::create(
            $this->user,
            $this->email,
            $this->country,
        );
        return $receipts->map(function ($receipt) use ($factory) {
            $factory->setItems($receipt->receiptDetails->toArray());
            return [
                $receipt->FechaComprobante->format('d/m/Y'),
                $receipt->FechaServDesde ? $receipt->FechaServDesde->format('d/m/Y') : '',
                $receipt->FechaServHasta ? $receipt->FechaServHasta->format('d/m/Y') : '',
                $receipt->FechaVencimiento->format('d/m/Y'),
                $receipt->Tipo,
                ModeTypeEnum::E->equals($receipt->Modo) ? 'Electrónica' : (ModeTypeEnum::T->equals($receipt->Modo) ? 'Talonario' : 'Otro'),
                str_pad($receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT) . '-' . str_pad($receipt->Numero, 8, '0', STR_PAD_LEFT),
                $receipt->person->NombreFantansia ?? $receipt->person->RazonSocial,
                $receipt->TipoDocumento,
                $receipt->NroDocumento,
                $receipt->person->Telefono ?? '',
                $receipt->Email,
                $receipt->person->Domicilio ?? '',
                $receipt->person->CodigoPostal ?? '',
                $receipt->person->city->Nombre ?? '',
                $receipt->person->province->Nombre ?? '',
                $receipt->inventory?->Nombre ?? '',
                $receipt->saleCondition?->Nombre ?? '',
                $receipt->currency->currencybase->CodigoMoneda,
                ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? -$receipt->ImporteTotalNeto : $receipt->ImporteTotalNeto,
                ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? -$factory->getVAT() : $factory->getVAT(),
                ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? -$factory->getTotalPerceptions() : $factory->getTotalPerceptions(),
                ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? -$receipt->ImporteTotalBruto : $receipt->ImporteTotalBruto,
                ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? -$receipt->Saldo : $receipt->Saldo,
                $receipt->Observaciones,
                $receipt->ObservacionesAfip,
                $receipt->integration?->Tipo ?? '',
                $receipt->IDVentaIntegracion ?? '',
                $receipt->originPos?->Descripcion ?? '',
                $receipt->seller?->Email ?? '',
                $receipt->FechaAlta->format('d/m/Y'),
            ];
        })->toArray();
    }
}
