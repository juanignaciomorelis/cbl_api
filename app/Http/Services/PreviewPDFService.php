<?php

namespace App\Http\Services;

use App\Repositories\Mssql\BudgetRepository;
use TCPDF;

class PreviewPDFService
{
    protected \TCPDF $pdf;

    public function __construct(public BudgetRepository $budgetRepository)
    {
        $this->pdf = new TCPDF();

        $this->pdf->setAutoPageBreak(true, 0);
        $this->pdf->SetAuthor('Contabilium');
        $this->pdf->SetTitle('Presupuesto');
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
    }

    public function preview($id){
        $data = $this->budget($id);
        $html = $this->generateHtml($data);
        return $this->pdf->Output('', 'S');
    }


    public function budget($id){
        $repository = $this->budgetRepository->getBudget($id);

        $userInfo = $repository->user->first();
        
        $location   = ($repository->person->province->first()) 
                    ? ($repository->person->province->first())->Nombre . ' , ' . ($repository->person->city->first())->Nombre
                    : ($repository->person->city->first())->Nombre;

        $ivaCondition = isset($userInfo->CondicionIva) ? config('previewpdf.ivaCondition.'.$userInfo->CondicionIva) : 'Consumidor Final';

        $startActivities    = isset($userInfo->FechaInicioActividades)
                            ? date('d-m-Y', strtotime($userInfo->FechaInicioActividades))
                            : date('d-m-Y');

        $cuit = $userInfo->CUIT != '' ? str_replace('-', '', $userInfo->CUIT) : '';

        $user = [
            'name' => $userInfo->Nombre,
            'businessName'  => $userInfo->RazonSocial,
            'cuit'  => $cuit,
            'phone' => $userInfo->Telefono,
            'residence' => $repository->user->Domicilio,
            'location' => $location,
            'ivaCondition' => $ivaCondition,
            'startActivities' => $startActivities,
        ];

        $budgetInfo = $repository->first();
        $budget = [
            'dischargeDate' => date('d-m-Y', strtotime($budgetInfo->FechaAlta)),
            'validityDate' => date('d-m-Y', strtotime($budgetInfo->FechaValidez)),
            'saleCondition' => ($repository->saleCondition->first())->Nombre ?? '',
            'currencySymbol' => ($repository->currency->currencyBase->first())->CodigoMoneda,
        ];

        return array_merge(
            ['general' => array_merge($user,$budget)],
            ['budgets' => $repository->get()->toArray()]);
    }


    public function generateHtml($data = null){
        $this->pdf->AddPage();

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
                <p><strong>Razón social:</strong> ' . htmlspecialchars('RazonSocial') . '</p>
                <p><strong>Domicilio:</strong> ' . htmlspecialchars('Domicilio') . '</p>
                <p><strong>Teléfono:</strong> ' . htmlspecialchars('Telefono') . '</p>
                <p><strong>CUIT:</strong> ' . htmlspecialchars('CUIT') . '</p>
                <p><strong>Condición de venta:</strong> ' . htmlspecialchars('CondicionVenta') . '</p>
                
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


        for ($i=1; $i < 10; $i++) {
            $html .= '
            <tr>
                <td>' . htmlspecialchars('CantidadEmpresas') . '</td>
                <td>' . htmlspecialchars('Codigo') . '</td>
                <td>' . htmlspecialchars('Descripcion') . '</td>
                <td>' . htmlspecialchars('ImporteTotalNeto') . '</td>
                <td>' . htmlspecialchars('CondicionIva') . '</td>
                <td>' . htmlspecialchars('Ver') . '</td>
                <td>' . htmlspecialchars('ImporteTotalNeto') . '</td>
            </tr>';
        }

        /*
        foreach ($data as $item) {
            $html .= '<tr>
                    <td>' . htmlspecialchars('CantidadEmpresas') . '</td>
                    <td>' . htmlspecialchars('Codigo') . '</td>
                    <td>' . htmlspecialchars('Descripcion') . '</td>
                    <td>' . htmlspecialchars('ImporteTotalNeto') . '</td>
                    <td>' . htmlspecialchars('CondicionIva') . '</td>
                    <td>' . htmlspecialchars('Ver') . '</td>
                    <td>' . htmlspecialchars('ImporteTotalNeto') . '</td>
                </tr>';
        }
        */

        $html .= '</tbody>
                </table>
            </div>
            <div class="footer">
                <p>Importe Total: $' . 'ImporteTotalNeto' . '</p>
            </div>
        </body>
        </html>';

        return $html;
    }
}
