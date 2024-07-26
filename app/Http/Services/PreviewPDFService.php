<?php

namespace App\Http\Services;

use App\Repositories\Mssql\BudgetRepository;
use Luecano\NumeroALetras\NumeroALetras;
use TCPDF;

class PreviewPDFService
{
    protected \TCPDF $pdf;
    protected int $budgetHeight;
    protected string $theme;
    protected int $decimals;
    protected int $tableHeight;

    public function __construct()
    {
        $this->budgetHeight = config('previewpdf.itemsHeight');
        $this->pdf  = new TCPDF();

        $this->pdf->setAutoPageBreak(true, 0);
        $this->pdf->SetAuthor('Contabilium');
        $this->pdf->SetTitle('Presupuesto');
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->SetMargins(2, 5, 5);
        $this->pdf->SetHeaderMargin(0);
        $this->pdf->SetFooterMargin(0);
    }

    public function preview($id, $type = null){
        match ($type) {
            default => $this->budgetHtml($this->budget($id)),
        };
        
        return $this->pdf->Output('', 'S');
    }


    private function budget($id){
        $repository = (new BudgetRepository)->getBudget($id);
        $this->decimals = $repository->user->CantidadDecimales ?? 2;
        $this->theme = $repository->user->Theme;
        $userInfo = $repository->person;
        
        $location   = $repository->person->province
                    ? $repository->person->province->Nombre . ' , ' . $repository->person->city->Nombre
                    : $repository->person->city->Nombre;

        $ivaCondition = isset($userInfo->CondicionIva) ? config('previewpdf.ivaCondition.'.$userInfo->CondicionIva) : 'Consumidor Final';

        $startActivities    = isset($userInfo->FechaInicioActividades)
                            ? date('d-m-Y', strtotime($userInfo->FechaInicioActividades))
                            : date('d-m-Y');

        $documentType = $userInfo->TipoDocumento;
        if($documentType == 'CUIT') $document = $userInfo->NroDocumento != '' ? str_replace('-', '', $userInfo->CUIT) : '';
        else $document = $userInfo->NroDocumento;

        $user = [
            'name' => $userInfo->Nombre,
            'businessName'  => $userInfo->RazonSocial,
            'cuit'  => $document,
            'phone' => $userInfo->Telefono,
            'residence' => $userInfo->Domicilio .' '. $userInfo->PisoDepto,
            'location' => $location,
            'ivaCondition' => $ivaCondition,
            'startActivities' => $startActivities,
            'saleCondition' => $repository->saleCondition->Nombre ?? '',
            'seller' => isset($repository->seller->Email )? 'Vendedor: '.$repository->seller->Email  :'',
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

        $nonTaxed = $repository->budgetDetails->where('Iva', 0)->sum(function ($bd){
            $subtotal = $bd->PrecioUnitario;
            if ($bd->Bonificacion > 0) {
                $subtotal = $subtotal - ($subtotal * $bd->Bonificacion / 100);
            }
            return $bd->Cantidad * $subtotal;
        });

        $footer = [
            'currencySymbol' => $repository->currency->currencyBase->CodigoMoneda,
            'netAmount' => round($netAmount, $this->decimals),
            'nonTaxed' => $nonTaxed,
            'iva' => ($repository->budgetDetails->first())->Iva,
            'ivaAmount' => round($iva, $this->decimals),
            'total' => round($repository->ImporteTotalNeto, $this->decimals),
            'observations' => $repository->Observaciones,
        ];

        $details = [];
        foreach ($repository->budgetDetails as $budgetDetails){
            $bonus = 0;
            if(isset($budgetDetails->Bonificacion)) $bonus = number_format($budgetDetails->Bonificacion,2, ',', '.');

            $iva = 0;
            if(isset($budgetDetails->Iva))$iva = number_format($budgetDetails->Iva,2, ',', '.');

            $details[] = [
                'description' => $budgetDetails->Concepto,
                'unitPrice' => $budgetDetails->PrecioUnitario,
                'quantity' => $budgetDetails->Cantidad,
                'bonus' => $bonus,
                'code' => $budgetDetails->concept->Codigo ?? '',
                'iva' => $iva,
            ];
        }

        return array_merge(
            ['general' => array_merge($user,$budget)],
            ['budgets' => $details],
            ['footer'  => $footer]);
    }


    private function budgetHtml($data = null){
        $header = $this->htmlHeader($data['general']);
        $footer = $this->htmlFooter($data['footer']);

        $budgets=[];
        $budgetHeight = 0;
        $this->tableHeight = 0;
        $count = count($data['budgets']);
        $b = 0;
        
        for ($i=0; $i < $count; $i++){
            $budgetDescription = $this->calculateTextHeight($data['budgets'][$i]['description'],185,8);
            $budgetCode = $this->calculateTextHeight($data['budgets'][$i]['code'],80,8);
            
            $budgetHeight = ($budgetCode > $budgetDescription) ? $budgetCode : $budgetDescription;

            var_dump($budgetCode, $budgetDescription, $budgetHeight);
            
            $this->tableHeight += ($budgetHeight + 20);
            $budgets[$b][] = [...$data['budgets'][$i], 'tableHeight' => $this->tableHeight];
            if($this->tableHeight > $this->budgetHeight){
                if(($count-1) != $i) $this->tableHeight = 0;
                $b++;
            }
        }

        exit;

        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');
            //Quitar Style de HTML y pasarlo como Style
            $html = '
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <title>Presupuesto</title>
                <style>
                    * { box-sizing: border-box; }
                    body { font-family: Arial, sans-serif; margin: 0px }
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
                    .itemsTableData { font-size: 8px; border-left: 1px solid #D9D9D9; }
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
                    .itemText { padding-top: 10px }
                </style>
            </head>
            <body>';

            $html .= $header;

            //if ($budget[0] == $budgets[0][0]) $budget['noTable'] = 1;
            $html .= $this->htmlItems($budget);
            array_pop($budgets);
            if(!$budgets){
                $html .= $this->lastTable() . '</tbody></table>';
                $html .= $footer;
            } else {
                $html .= '</tbody></table>';
            }

            $this->pdf->writeHTML($html);
        }
    }


    private function htmlHeader($header){
        return '
            <table class="headerTable">
            
                <tr class="noSpacing" margin="0" padding="0" height="5">
                    <td width="258" height="5" class="noSpacing"></td>
                    <td valign="middle" height="5" width="52" align="center" class="codeCell noSpacing"></td>
                    <td width="258" height="5" align="right" class="noSpacing"></td>
                </tr>
                <tr height="20" class="headerTableRow">
                    <td rowspan="3" width="258" height="45" class="headerTableData">
                        <img style="max-height: 45px" src="https://contabilium.com/static/images/logo_header.png" alt="logo de Contabilum" width="180">
                    </td>
                    <td valign="middle" height="35" width="52" rowspan="3" align="center" class="codeCell"><p style="font-size: 18px; line-height: 1">X <span style="font-size: 9px; line-height: 1"> Cod. P</span> </p></td>
                    <td width="258" align="right" class="headerTableData"><p class="budgetTitle">Presupuesto</p></td>
                </tr>
                <tr class="headerTableRow">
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
                <tr height="5"  class="infoTableRow noSpacing">
                    <td align="right" class="infoTableData noSpacing" height="5" colspan="2"></td>
                </tr>
                 <tr class="infoTableRow">
                        <td align="right" class="infoTableData" colspan="2"><p>'.htmlspecialchars($header['seller']). '</p></td>
                </tr>
                <tr class="infoTableRow">
                        <td class="infoTableData" colspan="2"><p>Razón social '.htmlspecialchars($header['businessName']). '</p></td>
                </tr>
                <tr class="infoTableRow">
                        <td class="infoTableData" colspan="2"><p>Domicilio ' . htmlspecialchars($header['residence']) . '  Tel ' . htmlspecialchars($header['phone']) . '</p></td>
                </tr>
                    <tr class="infoTableRow">
                        <td class="infoTableData"><p>Ubicación ' . htmlspecialchars($header['location']) . '</p></td>
                        <td class="infoTableData"><p>DNI: ' . htmlspecialchars($header['cuit']) . '</p></td>
                    </tr>
                    <tr  class="infoTableRow">
                        <td class="infoTableData"><p>Condición de venta ' . htmlspecialchars($header['saleCondition']) . '</p></td>
                        <td class="infoTableData"><p>Condición de IVA: ' . htmlspecialchars($header['ivaCondition']) . '</p></td>
                    </tr>
                    <tr class="noSpacing" margin="0" height="5">
                        <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                    </tr>
            </table>';
    }


    private function htmlFooter($footer){
        $toText = (new NumeroALetras)->toMoney($footer['total'], $this->decimals);
        $symbol = $footer['currencySymbol'];
        return '
            <table class="footerTable">
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
                <tr class="footerTableRow">
                    <td class="footerTableData"></td>
                    <td align="right" class="footerTableData"><p>Importe Neto Gravado: '.$symbol.round($footer['netAmount'], $this->decimals).'</p></td>
                </tr>
                <tr>
                    <td class="footerTableData"><p>'.'Son Pesos '.$toText.'</p></td>
                    <td align="right" class="footerTableData"><p>IVA '.$footer['iva'].'%: '.$footer['ivaAmount'].'</p></td>
                </tr>
                <tr>
                    <td colspan="2" class="footerTableData"><p style="font-size: 8px">'.nl2br($footer['observations']).'</p></td>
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
        $html = '
            <table cellpadding="3" class="itemsTable itemsTableBody">
                <thead class="itemsTableHead">
                    <tr class="itemsTableRow">
                        <th width="60" color="white" align="center" class="itemsTableHeader">Cantidad</th>
                        <th width="80" color="white" align="center" class="itemsTableHeader">Código</th>
                        <th width="185" color="white" align="center" class="itemsTableHeader">Descripción</th>
                        <th width="84" color="white" align="center" class="itemsTableHeader">Precio unitario</th>
                        <th width="40" color="white" align="center" class="itemsTableHeader">IVA</th>
                        <th width="40" color="white" align="center" class="itemsTableHeader">Bonif.</th>
                        <th width="80" color="white" align="center" class="itemsTableHeader">Importe</th>
                    </tr>
                </thead>
            <tbody height="650" class="itemsTableBody">
                 <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="60" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="80" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="185" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="84" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="40" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="40" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="80" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>';
        
        $noTable = isset($items['noTable']) ? $items['noTable'] : 0;
        unset($items['noTable']);
        foreach ($items as $item) {
            if (!is_numeric($item['unitPrice']) && is_numeric($item['quantity'])) $total = $item['unitPrice'] * $item['quantity'];
                else $total = '';
            $html .= '
                <tr valign="middle"  class="itemsTableRow">
                    <td width="60" valign="middle" align="center" class="itemsTableData">'.$item['quantity'].'</td>
                    <td width="80" valign="middle" align="center" class="itemsTableData">'.$item['code'].'</td>
                    <td width="185" valign="middle" align="center" class="itemsTableData">'.$item['description'].'</td>
                    <td width="84" valign="middle" align="right" class="itemsTableData">'.$item['unitPrice'].'</td>
                    <td width="40" valign="middle" align="right" class="itemsTableData">'.$item['iva'].' % </td>
                    <td width="40" valign="middle" align="right" class="itemsTableData">'.$item['bonus'].' %</td>
                    <td width="80" valign="middle" align="right" class="itemsTableData last">'.$total.'</td>
                </tr>
                 <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="60" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="80" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="185" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="84" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="40" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="40" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="80" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>
                ';
            
            if (!$noTable && $item == end($items)){
                $total = (570 - $item['tableHeight']);
                $total = 0;

                $html .='
                    <tr height="'.$total.'" bgColor="blue" class="itemsTableRow">
                        <td height="'.$total.'" class="itemsTableData"></td>
                        <td height="'.$total.'" class="itemsTableData"></td>
                        <td height="'.$total.'" class="itemsTableData"></td>
                        <td height="'.$total.'" class="itemsTableData"></td>
                        <td height="'.$total.'" class="itemsTableData"></td>
                        <td height="'.$total.'" class="itemsTableData"></td>
                        <td height="'.$total.'" class="itemsTableData last"></td>
                    </tr>';
            }
        }
        
        return $html;
    }

    private function lastTable(){
        $total = (420 - $this->tableHeight);
        return '
            <tr height="'.$total.'" bgColor="red" class="itemsTableRow">
                <td height="'.$total.'" class="itemsTableData"></td>
                <td height="'.$total.'" class="itemsTableData"></td>
                <td height="'.$total.'" class="itemsTableData"></td>
                <td height="'.$total.'" class="itemsTableData"></td>
                <td height="'.$total.'" class="itemsTableData"></td>
                <td height="'.$total.'" class="itemsTableData"></td>
                <td height="'.$total.'" class="itemsTableData last"></td>
            </tr>';
    }


    private function calculateTextHeight($text, $width, $fontSize) {
        $avergateCharWhitd = $fontSize * 0.55;
        $textWhitd = strlen($text) * $avergateCharWhitd;
        $lines = ceil($textWhitd / $width);

        return $lines * ($fontSize + 2);
    }

}
