<?php

namespace App\Http\Services;

use App\Repositories\Mssql\BudgetRepository;
use TCPDF;

class PreviewPDFService
{
    protected \TCPDF $pdf;
    protected int $rows;

    public function __construct(public BudgetRepository $budgetRepository)
    {
        $this->rows = config('previewpdf.items');
        $this->pdf  = new TCPDF();

        $this->pdf->setAutoPageBreak(true, 0);
        $this->pdf->SetAuthor('Contabilium');
        $this->pdf->SetTitle('Presupuesto');
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->SetMargins(0, 0, 0);
        $this->pdf->SetHeaderMargin(0);
        $this->pdf->SetFooterMargin(0);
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
            'residence' => $userInfo->Domicilio .' '. ($repository->person->first())->PisoDepto,
            'location' => $location,
            'ivaCondition' => $ivaCondition,
            'startActivities' => $startActivities,
            'saleCondition' => ($repository->saleCondition->first())->Nombre ?? '',
        ];

        $budgetInfo = $repository->first();
        $budget = [
            'Nº' => $repository->Numero,
            'dischargeDate' => date('d-m-Y', strtotime($budgetInfo->FechaAlta)),
            'validityDate' => date('d-m-Y', strtotime($budgetInfo->FechaValidez)),
        ];

        $netAmount = $repository->budgetDetails->where('Iva','>', 0)->sum(function ($bd){
            $subtotal = $bd->PrecioUnitario;
            if ($bd->Bonificacion > 0) {
                $subtotal = $subtotal - ($subtotal * $bd->Bonificacion / 100);
            }
            return $bd->Cantidad * $subtotal;
        });

        $iva = $repository->budgetDetails->sum(function ($x) {
            return (($x->PrecioUnitario * (1 - $x->Bonificacion / 100)) * ($x->Iva / 100)) * $x->Cantidad;
        });

        $decimals = $userInfo->CantidadDecimales;

        $footer = [
            'currencySymbol' => ($repository->currency->currencyBase->first())->CodigoMoneda,
            'netAmount' => round($netAmount, $decimals),
            'iva' => ($repository->budgetDetails->first())->Iva,
            'ivaAmount' => round($iva, $decimals),
            'total' => round($repository->ImporteTotalNeto, $decimals),
        ];

        return array_merge(
            ['general' => array_merge($user,$budget)],
            ['budgets' => $repository->budgetDetails->toArray()],
            ['footer'  => $footer]);
    }


    private function generateHtml($data = null){
        $header = $this->htmlHeader($data['general']);
        $footer = $this->htmlFooter($data['footer']);

        $budgets = array_chunk($data['budgets'], $this->rows);
        foreach ($budgets as $budget){
            $this->pdf->AddPage();
            //Quitar Style de HTML y pasarlo como Style
            $html = '
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <title>Presupuesto</title>
                <style>
                    * { box-sizing: border-box; }
                    body { font-family: Arial, sans-serif; margin: 0px; }
                    .header { background-color: #EBF2F9; padding: 0px , margin: 0px}
                    .content { margin: 0px; background-color: #fff; }
                    table { width: "100%"; border-collapse: collapse; margin: 0px; padding: 0xp 5px 0xp 10px }
                    th, td { padding: 0px; margin: 0px; text-align: left; }
                    tr { padding: 0px; margin: 0px;}
                    h1 { margin: 0px; }
                    p { margin: 0px;  font-size: 9px; line-height: 1.4 }
                    .headerTable { background-color: #EBF2F9 }
                    .infoTable { background-color: #D9D9D9; }
                    .infoTableData { padding: 5px 10px }
                    .headerTableRow { margin: 10px }
                    .itemsTable {}
                    .itemsTableHeader { background-color: #828282; color: white, text-align: center; padding: 5px 5px; font-size: 9px; }
                    .itemsTableHeader { background-color: #828282; font-weight: 400; padding: 5px 5px; font-size: 9px; }
                    .headerTableData { padding: 2px 5px; font-size: 9px; }
                    .itemsTableData { padding: 2px 5px; font-size: 8px; border-left: 1px solid #D9D9D9; height: 20px; }
                    .last { border-right: 1px solid #D9D9D9; }
                    .itemsTableBody { border-bottom: 1px solid #D9D9D9; }
                    .footer { background-color: #D9D9D9; padding: 10px; text-align: center; }
                    .total { font-size: 9px; text-align: right; }
                    .footerTable { background-color: #F2F2F2 }
                    .footerTableData { height: 20px }
                    .budgetTitle { font-size: 12px }
                    .budgetNumber { font-size: 13px !important }
                    .smallFont { font-size: 8px }
                    .codeCell { background-color: #BFBFBF; color: #fff }
                    .noSpacing {
                        margin:0;
                        padding: 0;
                        line-height: 0;
                    }
                </style>
            </head>
            <body>';

            $html .= $header;
            $html .= $this->htmlItems($budget);
            array_pop($budgets);
            if(!$budgets) $html .= $footer;

            $this->pdf->writeHTML($html);
        }
    }


    private function htmlHeader($header){
        return '
            <table class="headerTable">
                <tr height="20" class="headerTableRow">
                    <td width="240" class="headerTableData"></td>
                    <td valign="middle" height="35" width="52" rowspan="3" align="center" class="codeCell"><p style="font-size: 18px; line-height: 1">X <span style="font-size: 9px; line-height: 1"> Cod. P</span> </p></td>
                    <td width="240" align="right" class="headerTableData"><p class="budgetTitle">Presupuesto</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"></td>
                    <td align="right" class="headerTableData"><p class="smallFont">Original</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="10">
                    <td class="noSpacing" margin="0" height="10" colspan="2"></td>
                </tr>
            </table>
            <table class="headerTable">
                <tr class="headerTableRow">
                 <td class="headerTableData"></td>
                 <td align="right" class="headerTableData"><p class="budgetNumber">Nº: '.$header['Nº'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['name'].'</p></td>
                    <td align="right" class="headerTableData"><p class="budgetNumber">Fecha:'.date('d-m-Y').'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>SUIPACHA 250 1</p></td>
                    <td align="right" class="headerTableData"><p>Validez: '.$header['validityDate'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['location'].'</p></td>
                    <td align="right" class="headerTableData"><p>CUIT: 30708951842</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>Tel.: '.$header['phone'].'</p></td>
                    <td align="right" class="headerTableData"></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['ivaCondition'].'</p></td>
                    <td align="right" class="headerTableData"><p>Inicio de actividades: '.$header['startActivities'].'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
            </table>
            
            <table class="infoTable">
                <tr class="infoTableRow">
                        <td height="15" class="infoTableData" colspan="2"></td>
                </tr>
                <tr class="infoTableRow">
                        <td class="infoTableData" colspan="2"><p>Razón social '.htmlspecialchars($header['businessName']). '</p></td>
                </tr>
                <tr class="infoTableRow">
                        <td class="infoTableData" colspan="2"><p>Domicilio ' . htmlspecialchars($header['residence']) . '  Tel ' . htmlspecialchars($header['phone']) . '</p></td>
                </tr>
                    <tr class="infoTableRow">
                        <td class="infoTableData"><p>CUIT ' . htmlspecialchars($header['cuit']) . '</p></td>
                    </tr>
                    <tr  class="infoTableRow">
                        <td class="infoTableData"><p>Condición de venta ' . htmlspecialchars($header['saleCondition']) . '</p></td>
                    </tr>
                    <tr class="noSpacing" margin="0" height="5">
                        <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                    </tr>
            </table>';
    }


    private function htmlFooter($footer){
        $symbol = $footer['currencySymbol'];
        return '
            <table class="footerTable">
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
                <tr class="footerTableRow">
                    <td class="footerTableData"></td>
                    <td align="right" class="footerTableData"><p>Importe Neto Gravado: '.$symbol.$footer['netAmount'].'</p></td>
                </tr>
                <tr>
                    <td class="footerTableData"><p>Son Pesos SEIS MIL CINCUENTA MILLONES con CERO</p></td>
                    <td align="right" class="footerTableData"><p>IVA '.$footer['iva'].'%: '.$footer['ivaAmount'].'</p></td>
                </tr>
                <tr>
                    <td colspan="2" class="footerTableData"><p style="font-size: 8px">Nuestro horario de atención es de Lunes a Sábado de 9 a 20hs</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="65">
                    <td class="noSpacing" margin="0" height="65" colspan="2"></td>
                </tr>
                 <tr>
                    <td class="footerTableData"></td>
                    <td align="right" class="footerTableData"><p  class="budgetNumber">Importe Total: '.$symbol.' '.$footer['total']. '</p></td>
                </tr>
            </table>';
    }

    private function htmlItems($items){
        $tableQuantity = 0;
        $html = '
            <table cellpadding="3" class="itemsTable itemsTableBody">
                <thead class="itemsTableHead">
                    <tr class="itemsTableRow">
                        <th width="60" color="white" align="center" class="itemsTableHeader">Cantidad</th>
                        <th width="80" color="white" align="center" class="itemsTableHeader">Código</th>
                        <th width="150" color="white" align="center" class="itemsTableHeader">Descripción</th>
                        <th width="80" color="white" align="center" class="itemsTableHeader">Precio unitario</th>
                        <th width="40" color="white" align="center" class="itemsTableHeader">IVA</th>
                        <th width="40" color="white" align="center" class="itemsTableHeader">Bonif.</th>
                        <th width="80" color="white" align="center" class="itemsTableHeader">Importe</th>
                    </tr>
                </thead>
            <tbody height="650" class="itemsTableBody"> ';
        
        foreach ($items as $item) {
            $total = $item['PrecioUnitario'] * $item['Cantidad'];
            $html .= '
                <tr height="20" class="itemsTableRow">
                    <td width="60" align="center" height="20" class="itemsTableData">' . htmlspecialchars($item['Cantidad']) . '</td>
                    <td width="80" align="center" height="20" class="itemsTableData">' . htmlspecialchars('Codigo') . '</td>
                    <td width="150" align="center" height="20" class="itemsTableData">' . htmlspecialchars($item['Concepto']) . '</td>
                    <td width="80" align="right" height="20" class="itemsTableData">' . htmlspecialchars($item['PrecioUnitario']) . '</td>
                    <td width="40" align="right" height="20" class="itemsTableData">' . htmlspecialchars($item['Iva']) . '</td>
                    <td width="40" align="right" height="20" class="itemsTableData">' . htmlspecialchars($item['Bonificacion']) . '</td>
                    <td width="80" align="right" height="20" class="itemsTableData last">' . htmlspecialchars($total) . '</td>
                </tr>';

            $tableQuantity++;
        }

        if($tableQuantity < $this->rows){
            while ($tableQuantity <= $this->rows) {
                $html .= '
                <tr class="itemsTableRow">
                    <td class="itemsTableData"></td>
                    <td class="itemsTableData"></td>
                    <td class="itemsTableData"></td>
                    <td class="itemsTableData"></td>
                    <td class="itemsTableData"></td>
                    <td class="itemsTableData"></td>
                    <td class="itemsTableData last"></td>
                </tr>';

                $tableQuantity++;
            }
        }
        return $html .= '</tbody></table>';
    }
}
