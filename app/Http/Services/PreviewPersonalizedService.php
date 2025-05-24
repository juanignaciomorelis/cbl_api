<?php

namespace App\Http\Services;

use App\Providers\Addons\Facades\JWTAuth;
use Luecano\NumeroALetras\NumeroALetras;
use App\Http\Services\CalculateService;
use App\Traits\fileManagementTrait;

class PreviewPersonalizedService {
    private int $decimals;
    
    use fileManagementTrait;

    public function __construct() {
        $this->decimals = JWTAuth::user()->CantidadDecimales;
    }

    public function htmlTitle(){
        $html = '
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <title>Presupuesto</title>
                '.$this->htmlStyle().'
            </head>
            <body>';

        return preg_replace("/[\r\n|\n|\r]+/", '', $html);
    }

    
    private function htmlStyle(){
        return '
            <style>
                * { box-sizing: border-box; }
                body { font-family: Arial, sans-serif; margin: 0px }
                .header { padding: 0px , margin: 0px}
                .content { margin: 0px; }
                table { width: "100%"; border-collapse: collapse; margin: 0px; padding: 0xp 2px 0xp 10px }
                th, td { padding: 0px; margin: 0px; text-align: left; }
                tr { padding: 0px; margin: 0px;}
                h1 { margin: 0px; }
                p { margin: 0px;  font-size: 9px; line-height: 1.4 }
                .headerTable { background-color:  }
                .infoTable {}
                .infoTableData { padding: 5px 10px }
                .headerTableRow { margin: 10px }
                .itemsTable {}
                .itemsTableHeader { color: white, text-align: center; padding: 5px 5px; font-size: 9px; }
                .itemsTableHeader { font-weight: 400; padding: 5px 5px; font-size: 9px; }
                .headerTableData { padding: 2px 5px; font-size: 9px; }
                .itemsTableData { font-size: 8px; }
                .last {  }
                .itemsTableBody {  }
                .footer { padding: 10px; text-align: center; }
                .total { font-size: 9px; text-align: right; }
                .footerTable {  }
                .footerTableData { height: 20px }
                .budgetTitle { font-size: 12px }
                .budgetNumber { font-size: 13px !important }
                .smallFont { font-size: 8px }
                .codeCell { color: #fff }
                .noSpacing {
                    margin:0;
                    padding: 0;
                    line-height: 0;
                }
                .itemText { padding-top: 10px }
            </style>';
    }


    public function htmlHeader($header){
        //Hay 3 tipos de datos [user], [person], [budget]
        $logo = '';
        if (!empty($header['user']['logo'])){
            $logo = $this->getUserLogo($header['user']['logo'], JWTAuth::country());
        }

        $documentType = (JWTAuth::country() == 'cl') ? 'RUT' : 'CUIT';
        $budgetName = (JWTAuth::country() == 'cl') ? 'Cotizaciones' : 'Presupuesto';

        $html = '
            <table class="headerTable">
                <tr class="noSpacing" margin="0" padding="0" height="8">
                    <td colspan="3" height="8" class="noSpacing"></td>
                </tr>
                <tr class="noSpacing" margin="0" padding="0" height="5">
                    <td width="248" height="5" class="noSpacing"></td>
                    <td valign="middle" height="5" width="52" align="center" class="codeCell noSpacing"></td>
                    <td width="248" height="5" align="right" class="noSpacing"></td>
                </tr>
                <tr height="20" class="headerTableRow">
                    <td rowspan="2" width="248" height="35" class="noSpacing">
                        <img width="180" height="35" src="'.$logo.'" alt="logo"  />
                    </td>
                    <td valign="middle" height="35" width="52" rowspan="3" align="center" class="codeCell"><p style="font-size: 18px; line-height: 1">X <span style="font-size: 9px; line-height: 1"> Cod. P</span> </p></td>
                    <td width="248" align="right" class="headerTableData"><p class="budgetTitle">'.$budgetName.'</p></td>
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
                 <td align="right" class="headerTableData"><p class="budgetNumber">Nº: '.$header['budget']['Nº'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['user']['businessName'].'</p></td>
                    <td align="right" class="headerTableData"><p class="budgetNumber">Fecha:'.$header['budget']['dischargeDate'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['user']['addres'].'</p></td>
                    <td align="right" class="headerTableData"><p>Validez: '.$header['budget']['validityDate'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['user']['city'].' '.$header['user']['province'].'</p></td>
                    <td align="right" class="headerTableData"><p>'.$documentType.': '.$header['user']['cuit'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>Tel.: '.$header['user']['phone'].'</p></td>
                    <td align="right" class="headerTableData"></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['user']['ivaCondition'].'</p></td>
                    <td align="right" class="headerTableData"><p>Inicio de actividades: '.$header['user']['startActivities'].'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
            </table>
            
            <!-- Person -->
            <table class="infoTable">
                <tr height="5"  class="infoTableRow noSpacing">
                    <td align="right" class="infoTableData noSpacing" height="5" colspan="2"></td>
                </tr>
                 <tr height="15" class="infoTableRow">
                    <td height="15" align="right" class="infoTableData" colspan="2"><p>'.$header['person']['seller'].'</p></td>
                </tr>
                <tr height="15" class="infoTableRow">
                    <td height="15" class="infoTableData" colspan="2"><p>Razón social '.$header['person']['businessName'].'</p></td>
                </tr>
                <tr height="15" class="infoTableRow">
                    <td height="15" class="infoTableData" colspan="2"><p>Domicilio '.$header['person']['addres'].'  Tel '.$header['person']['phone'].'</p></td>
                </tr>
                <tr height="15" class="infoTableRow">
                    <td height="15" class="infoTableData"><p>Ubicación '.$header['person']['province'].' '.$header['person']['city'].'</p></td>
                    <td height="15" class="infoTableData"><p>'.$header['person']['documentType'].' : '.$header['person']['documentNº'].'</p></td>
                </tr>
                <tr height="15" class="infoTableRow">
                    <td height="15" class="infoTableData"><p>Condición de venta '.$header['person']['salesCondition'].'</p></td>
                    <td height="15" class="infoTableData"><p>Condición de IVA: '.$header['person']['ivaCondition'].'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
            </table>';
        
        return preg_replace("/[\r\n|\n|\r]+/", '', $html);
    }


    public function htmlFooter($footer){
        $toText = (new NumeroALetras)->toMoney($footer['total'], $this->decimals);
        $total = number_format(round($footer['total'], $this->decimals), $this->decimals, ',', '.');
        $symbol = $footer['currencySymbol'];

        
        $grossIncome = '';
        if (!empty($footer['grossIncome'])) {
            $grossIncome = '<td align="right" class="footerTableData"><p>Ingresos Brutos: '.$symbol.' '.$footer['grossIncome']. '</p></td>';
        }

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
                    <td class="footerTableData"><p>'.'Son Pesos '.$toText.'</p></td>'.
                    $this->ivasFooter($footer).'
                <tr>
                    <td colspan="2" class="footerTableData"><p style="font-size: 8px">'.nl2br($footer['observations']).'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="65">
                    <td class="noSpacing" margin="0" height="65" colspan="2"></td>
                </tr>
                 <tr>
                    <td class="footerTableData"></td>'
                    .$grossIncome.
                    '<td align="right" class="footerTableData"><p  class="budgetNumber">Importe Total: '.$symbol.' '.$total. '</p></td>
                </tr>
            </table>';
    }


    private function ivasFooter($values = null) : string {
        if(!$values['ivas'])
            return '<td align="right" class="footerTableData"><p></p></td>';
        
        $html = '';
        $first = true;
        
        $netAmount = CalculateService::StrToNumConverter($values['netAmount']);        
        
        foreach ($values['ivas'] as $key => $value) {

            $iva = is_string($key) ? CalculateService::StrToNumConverter($key) : $key;
            $totalIva = CalculateService::calculateIva($netAmount, $iva);
            $total = number_format(round($totalIva, $this->decimals), $this->decimals, ',', '.');

            if ($first){
                $html .= '<td align="right" class="footerTableData"><p>IVA '.$iva.'%: '.$values['currencySymbol'] . ''. $total.'</p></td></tr>';
                $first = false;
                continue;
            }
            
            $html .='
            <tr>
                <td class="footerTableData"><p></p></td>
                <td align="right" class="footerTableData"><p>IVA '.$iva.'%: '.$values['currencySymbol'] . ''. $total.'</p></td>
            </tr>';

        }

        return $html;
    }

    public function htmlItems($items){
        $html = '
            <table cellpadding="3" class="itemsTable itemsTableBody">
                <thead class="itemsTableHead">
                    <tr class="itemsTableRow">
                        <th width="70" color="white" align="center" class="itemsTableHeader"></th>
                        <th width="60" color="white" align="center" class="itemsTableHeader"></th>
                        <th width="188" color="white" align="center" class="itemsTableHeader"></th>
                        <th width="94" color="white" align="center" class="itemsTableHeader"></th>
                        <th width="40" color="white" align="center" class="itemsTableHeader"></th>
                        <th width="35" color="white" align="center" class="itemsTableHeader"></th>
                        <th width="65" color="white" align="center" class="itemsTableHeader"></th>
                    </tr>
                </thead>
            <tbody height="650" class="itemsTableBody">
                 <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="70" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="60" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="188" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="94" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="40" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="35" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="65" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>';
        
        $noTable = isset($items['noTable']) ? $items['noTable'] : 0;
        unset($items['noTable']);
        foreach ($items as $item) {
            if (is_numeric($item['unitPrice']) && is_numeric($item['quantity'])) $total = $item['unitPrice'] * $item['quantity'];
                else $total = '';
            
            if (is_numeric($total)) $total = number_format(round($total,$this->decimals),$this->decimals, ',', '.');
            $unitPrice = number_format(round($item['unitPrice'],$this->decimals),$this->decimals, ',', '.');
            $code = $item['code'] ?? '';
            
            $html .= '
                <tr height="'.$item['itemHeight'].'" valign="middle"  class="itemsTableRow">
                    <td height="'.$item['itemHeight'].'" width="70" valign="middle" align="center" class="itemsTableData">'.$item['quantity'].'</td>
                    <td width="60" height="'.$item['itemHeight'].'" valign="middle" align="center" class="itemsTableData">'.$code.'</td>
                    <td width="188" height="'.$item['itemHeight'].'" valign="middle" align="center" class="itemsTableData">'.$item['description'].'</td>
                    <td width="94" height="'.$item['itemHeight'].'" valign="middle" align="right" class="itemsTableData">'.$unitPrice.'</td>
                    <td width="40" height="'.$item['itemHeight'].'" valign="middle" align="right" class="itemsTableData">'.$item['iva'].' % </td>
                    <td width="35" height="'.$item['itemHeight'].'" valign="middle" align="right" class="itemsTableData">'.$item['bonus'].' %</td>
                    <td width="65" height="'.$item['itemHeight'].'" valign="middle" align="right" class="itemsTableData last">'.$total.'</td>
                </tr>
                <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="70" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="60" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="188" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="94" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="40" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="35" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="65" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>
                ';
            
            if (!$noTable && $item == end($items)){
                $total = (570 - $item['tableHeight']);
                $total = 0;

                $html .='
                    <tr height="'.$total.'" class="itemsTableRow">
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

    public function lastTable($tableHeight){
        $total = (350 - $tableHeight);
        return '
            <tr height="'.$total.'" class="itemsTableRow">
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
