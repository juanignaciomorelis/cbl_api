<?php

namespace App\Exports;

use App\Domain\DTO\InvoiceDetailDTOInterface;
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

class ReceiptDetailedExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithEvents
{
    public function __construct(
        private readonly Collection $receipts,
        private readonly Usuario    $user,
        private readonly string     $country,
        private readonly string     $email,
    )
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
                $event->sheet->setAutoFilter("A1:AP{$lastRow}");
            },
        ];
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
            'Cantidad',
            'Codigo',
            'Producto',
            'Cuenta Contable',
            'Centro de costos',
            'Precio Unitario',
            'SubTotal',
            'Bonificacion',
            'SubTotal Bonif',
            'Iva',
            'Subtotal Iva',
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

    private function makeRows(Collection $receipts): array
    {
        $factory = ReceiptStrategyFactory::create(
            $this->user,
            $this->email,
            $this->country,
        );

        return $receipts->map(function ($receipt) use ($factory) {
            $factory->setItems($receipt->receiptDetails);

            return collect($factory->getItems())->map(function (InvoiceDetailDTOInterface $detail) use ($receipt, $factory) {
                $isCreditNote = ReceiptTypeEnum::isCreditNote($receipt->Tipo);
                $subTotalBonus = ($detail->getUnitPrice() * (1 - $detail->getDiscount() / 100)) * $detail->getQuantity();

                return [
                    $receipt->FechaComprobante->format('d/m/Y'),
                    optional($receipt->FechaServDesde)->format('d/m/Y') ?? '',
                    optional($receipt->FechaServHasta)->format('d/m/Y') ?? '',
                    $receipt->FechaVencimiento->format('d/m/Y'),
                    $receipt->Tipo,
                    $this->getModeDescription($receipt->Modo),
                    $this->formatSalePoint($receipt->salePoint->Punto, $receipt->Numero),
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
                    $isCreditNote ? -$receipt->ImporteTotalNeto : $receipt->ImporteTotalNeto,
                    $isCreditNote ? -$factory->getVAT() : $factory->getVAT(),
                    $isCreditNote ? -$factory->getTotalPerceptions() : $factory->getTotalPerceptions(),
                    $isCreditNote ? -$receipt->ImporteTotalBruto : $receipt->ImporteTotalBruto,
                    $isCreditNote ? -$receipt->Saldo : $receipt->Saldo,
                    $isCreditNote ? -$detail->getQuantity() : $detail->getQuantity(),
                    $detail->getCode(),
                    $detail->getDescription(),
                    $detail->getAccountPlanCode(),
                    $detail->getCostCenter(),
                    $isCreditNote ? -$detail->getUnitPrice() : $detail->getUnitPrice(),
                    $isCreditNote ? -$detail->getTotalWithoutVat() : $detail->getTotalWithoutVat(),
                    $detail->getDiscount(),
                    $detail->getDiscount() > 0 ? ($isCreditNote ? -$subTotalBonus : $subTotalBonus) : 0,
                    $detail->getVat(),
                    $isCreditNote ? -$detail->getTotalWithVat() : $detail->getTotalWithVat(),
                    $receipt->Observaciones,
                    $receipt->ObservacionesAfip,
                    $receipt->integration?->Tipo ?? '',
                    $receipt->IDVentaIntegracion ?? '',
                    $receipt->originPos?->Descripcion ?? '',
                    $receipt->seller?->Email ?? '',
                    $receipt->FechaAlta->format('d/m/Y'),
                ];
            })->toArray();
        })->toArray();
    }

    private function getModeDescription($mode): string
    {
        return match ($mode) {
            ModeTypeEnum::E => 'Electrónica',
            ModeTypeEnum::T => 'Talonario',
            default => 'Otro',
        };
    }

    private function formatSalePoint($salePoint, $number): string
    {
        return str_pad($salePoint, 4, '0', STR_PAD_LEFT) . '-' . str_pad($number, 8, '0', STR_PAD_LEFT);
    }
}
