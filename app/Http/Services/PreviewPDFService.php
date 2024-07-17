<?php

namespace App\Http\Services;

use App\Http\Resources\Collection\BudgetCollection;
use App\Repositories\Mssql\BudgetRepository;
use TCPDF;

class PreviewPDFService
{
    protected \TCPDF $pdf;

    public function __construct(public BudgetRepository $budgetRepository){
        $this->pdf = new TCPDF();

        $this->pdf->setAutoPageBreak(true,0);
        $this->pdf->SetAuthor('Contabilium');
        $this->pdf->SetTitle('Presupuesto');
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
    }

    public function preview(){
        $html = $this->budget();
        $this->pdf->writeHTML($html, true, false, true, false, '');
        return $this->pdf->Output('', 'S');
    }


    public function budget() {
        $this->pdf->AddPage();
        $repository = $this->budgetRepository->getBudgets([])->get();

        $budgets = $repository->map(function ($budget) {
            return [
                'Numero' => $budget->Numero,
                'Nombre' => $budget->Nombre,
                'Descripcion' => $budget->Descripcion,
                'Observaciones' => $budget->Observaciones,
                'ImporteTotalNeto' => $budget->ImporteTotalNeto,
                'ImporteTotalBruto' => $budget->ImporteTotalBruto,
                'IDCondicionVenta' => $budget->IDCondicionVenta,
                'IDMoneda' => $budget->IDMoneda,
                'TipoDeCambio' => $budget->TipoDeCambio,
                'IdVendedor' => $budget->IdVendedor,
                'Persona' => $budget->person ? [
                    'RazonSocial' => $budget->person->RazonSocial,
                    'Telefono' => $budget->person->Telefono,
                    'Domicilio' => $budget->person->Domicilio,
                    'NroDocumento' => $budget->person->NroDocumento,
                ] : null,
            ];
        });
        

        $html = '
                <!DOCTYPE html>
                <html lang="es">
                <head>
                    <meta charset="UTF-8">
                    <title>Presupuesto</title>
                    <style>
                        body { font-family: DejaVu Sans, sans-serif; }
                        .header { text-align: center; margin-bottom: 20px; }
                        .content { margin: 20px; }
                        .footer { text-align: center; margin-top: 20px; }
                        table { width: 100%; border-collapse: collapse; }
                        table, th, td { border: 1px solid black; }
                        th, td { padding: 8px; text-align: left; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>Presupuesto</h1>
                    </div>
                    <div class="content">
                        <p><strong>Razón social:</strong> ' . htmlspecialchars($budgets->Personas->RazonSocial) . '</p>
                        <p><strong>Domicilio:</strong> ' . htmlspecialchars($budgets->Personas->Domicilio) . '</p>
                        <p><strong>Teléfono:</strong> ' . htmlspecialchars($budgets->Personas->Telefono) . '</p>
                        <p><strong>CUIT:</strong> ' . htmlspecialchars($budgets[0]['CUIT']) . '</p>
                        <p><strong>Condición de venta:</strong> ' . htmlspecialchars($budgets->IDCondicionVenta) . '</p>
                        
                        <table>
                            <thead>
                                <tr>
                                    <th>Cantidad</th>
                                    <th>Código</th>
                                    <th>Descripción</th>
                                    <th>Precio unitario</th>
                                    <th>IVA</th>
                                    <th>Bonificación</th>
                                    <th>Importe</th>
                                </tr>
                            </thead>
                            <tbody>';

        foreach ($budgets as $item) {
            unset($item['Personas']);
            $html .= '<tr>
                            <td>' . htmlspecialchars($item['CantidadEmpresas']) . '</td>
                            <td>' . htmlspecialchars($item['Codigo']) . '</td>
                            <td>' . htmlspecialchars($item['Descripcion']) . '</td>
                            <td>' . htmlspecialchars($item['ImporteTotalNeto']) . '</td>
                            <td>' . htmlspecialchars($item['CondicionIva']) . '</td>
                            <td>' . htmlspecialchars('Ver') . '</td>
                            <td>' . htmlspecialchars($item['ImporteTotalNeto']) . '</td>
                        </tr>';
        }

        $html .= '</tbody>
                        </table>
                    </div>
                    <div class="footer">
                        <p>Importe Total: $' . array_sum(array_column($budgets, 'ImporteTotalNeto')) . '</p>
                    </div>
                </body>
                </html>';
        
        return $html;
    }
}