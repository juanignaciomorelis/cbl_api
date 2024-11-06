<?php

namespace App\Exports;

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

class ReceiptExport implements  FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithEvents
{

    public function __construct(private readonly Collection $receipts)
    {
    }


    public function collection()
    {
        return collect($this->makeRows($this->receipts));
    }

    public function headings(): array
    {
        return [
            'Razon Social',
            'Tipo Doc',
            'Documento',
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
            AfterSheet::class => function(AfterSheet $event) {
                $lastRow = $event->sheet->getHighestRow();
                $event->sheet->setAutoFilter("A1:M{$lastRow}");
            },
        ];
    }

    private function makeRows(Collection $receipts): array
    {
        return $receipts->map(function ($receipt) {
            return [
                $receipt->RazonSocial,
                $receipt->TipoDocumento,
                $receipt->NroDocumento,
            ];
        })->toArray();
    }
}
