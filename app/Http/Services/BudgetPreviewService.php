<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Models\City;
use App\Models\Province;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BudgetRepository;
use Carbon\Carbon;
use Luecano\NumeroALetras\NumeroALetras;
use App\Http\Services\CalculateService;
use App\Traits\fileManagementTrait;

class BudgetPreviewService {
    private int $decimals;
    private string $theme;
    private $logoFooter = '';
    
    use fileManagementTrait;
    
    public function __construct(){
        $this->logoFooter = public_path('images/footer-logo.png');
    }

    public function makeBudget($id){
        $repository = (new BudgetRepository)->getBudget($id);
        if (!$repository) throw new ContabiliumException('BUDGET_NOT_FOUND');
        
        $this->decimals = $repository->user->CantidadDecimales ?? 2;
        $this->theme = (JWTAuth::country() == 'ar') ? $repository->user->TemplateFc : 'default';
        
        $budgetDetails = $this->makeBudgetDetails($repository->budgetDetails);
        return [
            'personalized' => !in_array($this->theme, array_keys(config('previewpdf.budget.template'))),
            'template' => $this->theme,
            'header' => [
                 'user' => $this->makeUserData($repository->user),
                 'person' => [
                     ...$this->makePersonData($repository->person),
                     'seller' => $repository->seller?->Email ?? '',
                     'salesCondition' => $repository->saleCondition?->Nombre ?? '',
                 ],
                 'budget' => [
                     'Nº' => $repository->Numero,
                     'dischargeDate' => (new Carbon($repository->FechaAlta))->format('d-m-Y'),
                     'validityDate' => (new Carbon($repository->FechaValidez))->format('d-m-Y'),
                 ],
             ],
             'budgets' => $budgetDetails['details'],
             'footer' => [
                 ...$this->makeFooter($repository),
                 'ivas' => $budgetDetails['ivas'],
             ],
        ];
    }
    

    private function makeUserData($user) : array {
        return [
            'businessName' => $user?->RazonSocial ?? '',
            'addres' => $user->Domicilio ?? '',
            'province' => (Province::select('Nombre')->where('IDProvincia', $user->IDProvincia)->first())?->Nombre ?? '',
            'city' => (City::select('Nombre')->where('IDCiudad', $user->IDCiudad)->first())?->Nombre ?? '',
            'phone'=> $user->Telefono ?? '',
            'ivaCondition'  => config('previewpdf.ivaCondition.'.$user->CondicionIva), //¿Puede ser null?
            'startActivities' => date('d-m-Y', strtotime($user->FechaInicioActividades)),
            'cuit' => $user->CUIT ?? '', // ¿Siempre es cuit?
            'logo' => $user->Logo ?? '',
        ];
    }
    
    private function makePersonData($person) : array {
        //En base a .NET Revisar
        if(($person->TipoDocumento) == 'CUIT' && ($person->NroDocumento) != '')
            $document = str_replace('-', '', $person->NroDocumento);
        else
            $document = $person->NroDocumento;

        return [
            'businessName' => $person->RazonSocial ?? '',
            'province' => $person->province?->Nombre ?? '',
            'addres' => $person->Domicilio ?? '',
            'floor' => $person->PisoDepto ?? '',
            'city' => $person->city->Nombre == 'SIN IDENTIFICAR' ? '' : $person->city?->Nombre ?? '',
            'phone' => $person->Telefono ?? '',
            'ivaCondition' => config('previewpdf.ivaCondition.'.$person->CondicionIva) ?? 'Consumidor Final',
            'documentType' => $person->TipoDocumento ?? '',
            'documentNº' => $document ?? '',
        ];
    }

    private function makeFooter($repository) : array {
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

        $bonus = $repository->budgetDetails->where('Bonificacion','>', 0)->sum(function ($bd){
            $unitPrice = $bd->Iva > 0 ? CalculateService::calculatePriceWithIva($bd->PrecioUnitario, $bd->Iva)
                                      : $bd->PrecioUnitario;

            return $bd->Cantidad * (($unitPrice * $bd->Bonificacion) / 100);
        });

        //Revisar
        $observations =
            $repository->Observaciones
                ? $repository->Observaciones
                : $repository->user->ObservacionesPresupuestos;
        
        if ($observations == '<montopresupuesto>')
            $observations = $repository->ImporteTotalNeto;

        if ($observations == '<montofc_sec>'){
            $default = JWTAuth::user()->currencies->where('PorDefecto',1)->first();
            $currency = $repository->currency->currencybase;

            if ($currency != $default && $currency == 1)
                $observations = ($repository->ImporteTotalNeto * $repository->TipoDeCambio);

            if ($currency != $default && $currency == 2)
                $observations = ($repository->ImporteTotalNeto / $repository->TipoDeCambio);
        }

        if ($observations == '<tipodecambio>') {
            $observations = $repository->ImporteTotalNeto * $repository->TipoDeCambio;
        }

        return [
            'currencySymbol' => $repository->currency->currencyBase->CodigoMoneda,
            'netAmount' => number_format($netAmount, $this->decimals, ',', '.'),
            'grossIncome' => $repository->user->IIBB ?? '',
            'nonTaxed' => $nonTaxed,
            'iva' => ($repository->budgetDetails->first())->Iva,
            'ivaAmount' => number_format($iva, $this->decimals, ',', '.'),
            'bonus' => $bonus,
            'total' => $repository->ImporteTotalNeto,
            'observations' => $observations,
        ];
    }

    private function makeBudgetDetails($budgets) : array {
        $details = [];
        $ivas = [];
        foreach ($budgets as $budgetDetails){
            $amount = ($budgetDetails->PrecioUnitario * ($budgetDetails->Iva / 100));
            $bonus = 0;
            if(isset($budgetDetails->Bonificacion)) $bonus = number_format($budgetDetails->Bonificacion,2, ',', '');

            $iva = 0;
            if(isset($budgetDetails->Iva))$iva = $budgetDetails->Iva;

            if(isset($ivas[$iva])) $ivas[$iva] += $amount ;
                else $ivas[$iva] = $amount;
            
            $details[] = [
                'description' => $budgetDetails->Concepto,
                'unitPrice' => $budgetDetails->PrecioUnitario,
                'quantity' => $budgetDetails->Cantidad,
                'bonus' => (float)$bonus,
                'code' => $budgetDetails->concept->Codigo ?? '',
                'iva' => (float)$iva,
            ];
        }
        return [ 'details'=> $details, 'ivas'=> $ivas ];
    }


    public function htmlTitle($personalized){
        $html = '
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <title>Presupuesto</title>
                '.$this->htmlStyle($personalized).'
            </head>
            <body>';

        return preg_replace("/[\r\n|\n|\r]+/", '', $html);
    }

    
    private function htmlStyle($personalized){
        
        if ($personalized) {
            $html = '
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
        } else {
            $html = '
            <style>
                * { box-sizing: border-box; }
                body { font-family: Arial, sans-serif; margin: 0px, padding: 0px }
                .header { background-color: '.config('previewpdf.budget.template.'.$this->theme).'; padding: 0px , margin: 0px}
                .content { margin: 0px; background-color: #fff; }
                table { width: "100%"; border-collapse: collapse; margin: 0px; padding: 0xp 5px 0xp 10px }
                th, td { padding: 0px; margin: 0px; text-align: left; }
                tr { padding: 0px; margin: 0px;}
                h1 { margin: 0px; }
                p { margin: 0px;  font-size: 9px; line-height: 1.4 }
                .headerTable { background-color: '.config('previewpdf.budget.template.'.$this->theme).' }
                .infoTable { background-color: #D9D9D9; }
                .infoTableData { padding: 5px 10px }
                .headerTableRow { margin: 10px }
                .itemsTable {}
                .itemsTableHeader { background-color: #828282; color: white, text-align: center; padding: 5px 5px; font-size: 9px; }
                .itemsTableHeader { background-color: #828282; font-weight: 400; padding: 5px 5px; font-size: 9px; }
                .headerTableData { padding: 2px 5px; font-size: 9px; }
                .itemsTableData { font-size: 8px; border-left: 1px solid #D9D9D9; }
                .last { border-right: 1px solid #D9D9D9; }
                .lastItemBorder { border-bottom: 1px solid #D9D9D9; }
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
                .noSpacingItem {
                    margin:0;
                    padding: 0;
                    line-height: 8px;
                }
                .itemText { padding-top: 10px }
            </style>';
        }
        
        
        return $html;
    }


    public function htmlHeader($header){

        //Hay 3 tipos de datos [user], [person], [budget]
        $logo = '';
        if (!empty($header['user']['logo'])){
            $logo = $this->getUserLogo($header['user']['logo']);
        }

        $documentType = (JWTAuth::country() == 'cl') ? 'RUT' : 'CUIT';
        $budgetName = (JWTAuth::country() == 'cl') ? 'Cotizaciones' : 'Presupuesto';
        
        $city = $header['person']['city'] != 'SIN IDENTIFICAR' ? $header['person']['city'] : '';
        $floor = isset($header['person']['floor']) ? $header['person']['floor'] : '';
        
        $html = '
            <table class="headerTable">
                <tr bgcolor="#fff" class="noSpacing" margin="0" padding="0" height="5">
                    <td colspan="3" height="5" class="noSpacing"></td>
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
                 <tr class="infoTableRow">
                    <td align="right" class="infoTableData" colspan="2"><p>'.$header['person']['seller'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData" colspan="2"><p>Razón social '.$header['person']['businessName'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData" colspan="2"><p>Domicilio '.$header['person']['addres'].' '.$floor.' Tel '.$header['person']['phone'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData"><p>Ubicación '.$header['person']['province'].' '.$city.'</p></td>
                     <td class="infoTableData"><p>'.$header['person']['documentType'].' : '.$header['person']['documentNº'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData"><p>Condición de venta '.$header['person']['salesCondition'].'</p></td>
                    <td class="infoTableData"><p>Condición de IVA: '.$header['person']['ivaCondition'].'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
            </table>';
        
        return preg_replace("/[\r\n|\n|\r]+/", '', $html);
    }


    public function htmlFooter($footer, $personalized){
        $toText = (new NumeroALetras)->toMoney($footer['total'], $this->decimals);
        $total = number_format(round($footer['total'], $this->decimals), $this->decimals, ',', '.');
        $symbol = $footer['currencySymbol'];
        $symbolDescription = config('currency.'.$symbol);
        
        $logoFooter = $personalized ? '' 
                : '<table height="12">
                    <tr height="12" class="noSpacing">
                    <td colspan="7" align="center" height="12" class="noSpacing">
                    <img width="45" height="12" style="max-height: 12" src="'.$this->logoFooter.'" alt="footer 1" />
                        </td>
                        </tr>
                  </table>';
        
        $bonus = $this->totalHTMLMake(number_format(round($footer['bonus'], $this->decimals), $this->decimals, ',', '.'), $symbol, 'Bonificación');
        
        $netAmount = $this->totalHTMLMake($footer['netAmount'], $symbol, 'Importe Neto Gravado');
        
        $ivaAmount = $this->totalHTMLMake($footer['ivaAmount'], $symbol, 'IVA');
        
        $nonTaxed = $this->totalHTMLMake($footer['nonTaxed'], $symbol, 'No Gravado/Exento');
        

        return '
            <table class="footerTable">
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
                ' . $bonus . $netAmount . $ivaAmount . $nonTaxed . '
                <tr>
                    <td class="footerTableData"><p>Son ' . $symbolDescription .' ' . $toText . '</p></td>'.
                    $this->ivasFooter($footer).'
                <tr>
                    <td colspan="2" class="footerTableData"><p style="font-size: 8px">'.nl2br($footer['observations']).'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="65">
                    <td class="noSpacing" margin="0" height="65" colspan="2"></td>
                </tr>
                 <tr>
                    <td class="footerTableData"></td>
                    <td align="right" class="footerTableData"><p  class="budgetNumber">Importe Total: '.$symbol.' '.$total. '</p></td>
                </tr>
            </table>' . $logoFooter;
    }
    
    private function totalHTMLMake($footer, $symbol, $title){
        return !(int)$footer ? '' 
                             : '<tr class="footerTableRow">
                                 <td class="footerTableData"></td>
                                 <td align="right" class="footerTableData"><p>'. $title .': '. $symbol . $footer .'</p></td>
                                </tr>';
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


    public function htmlItems($items, $personalized){

        $html = '
            <table cellpadding="3" class="itemsTable itemsTableBody">
                <thead class="itemsTableHead">
                    <tr class="itemsTableRow">
                        <th width="70" color="white" align="center" class="itemsTableHeader">Cantidad</th>
                        <th width="60" color="white" align="center" class="itemsTableHeader">Código</th>
                        <th width="188" color="white" align="center" class="itemsTableHeader">Descripción</th>
                        <th width="94" color="white" align="center" class="itemsTableHeader">Precio unitario</th>
                        <th width="40" color="white" align="center" class="itemsTableHeader">IVA</th>
                        <th width="35" color="white" align="center" class="itemsTableHeader">Bonif.</th>
                        <th width="65" color="white" align="center" class="itemsTableHeader">Importe</th>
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
            //if (is_numeric($item['unitPrice']) && is_numeric($item['quantity'])) $total = CalculateService::calculatePriceWithIva($item['unitPrice'], $item['iva']) * $item['quantity'];
            
            if(isset($item['iva']) && $item['iva'] > 0) {
                $unitPrice =  CalculateService::calculatePriceWithIva($item['unitPrice'], $item['iva']) * $item['quantity'];
            }else {
                $unitPrice = $item['unitPrice'];
            }

            //$unitPrice = number_format(round($item['unitPrice'],$this->decimals),$this->decimals, ',', '.');
            $code = $item['code'] ?? '';

            $bonus = CalculateService::calculateBonus($unitPrice, $item['bonus']);
            
            if($item['bonus'] > 0) {
                $total = ($unitPrice * $item['quantity']) - $bonus;
            } else {
                $total = (is_numeric($item['unitPrice']) && is_numeric($item['quantity'])) ? $item['unitPrice'] * $item['quantity'] : '';
            }
            
            $unitPriceNumber = number_format(round($unitPrice, $this->decimals), $this->decimals, ',', '.');
            if (is_numeric($total)) $totalNumber = number_format(round($total, $this->decimals),$this->decimals, ',', '.');
            
            $html .= '
                <tr height="'.$item['itemHeight'].'" valign="middle"  class="itemsTableRow">
                    <td height="'.$item['itemHeight'].'" width="70" valign="middle" align="center" class="noSpacingItem itemsTableData">'.$item['quantity'].'</td>
                    <td width="60" height="'.$item['itemHeight'].'" valign="middle" align="center" class="noSpacingItem itemsTableData">'.$code.'</td>
                    <td width="188" height="'.$item['itemHeight'].'" valign="middle" align="center" class="noSpacingItem itemsTableData">'.$item['description'].'</td>
                    <td width="94" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData">'.$unitPriceNumber.'</td>
                    <td width="40" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData">'.$item['iva'].' % </td>
                    <td width="35" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData">'.$item['bonus'].' %</td>
                    <td width="65" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData last">'.$totalNumber.'</td>
                </tr>
                ';

            if ($item == end($items)){
                $isBeforeLast = isset($item['isBeforeLast']) && $item['isBeforeLast'] == true;
                $isLast = isset($item['isLast']) && $item['isLast'] == true;
            
                $footerItemHeight = ($isBeforeLast || $isLast) ? 155 : 0;
                $total = (525 - ($item['tableHeight'] + $footerItemHeight));

                $html .='
                    <tr height="'.$total.'" class="itemsTableRow">
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData last lastItemBorder"></td>
                    </tr>';
            }
            
            if (!$personalized) {
                if ($item == end($items) && !isset($item['isLast'])){
                    $html .='
                         <tr height="12" class="noSpacing">
                            <td align="center" colspan="7" height="12" class="noSpacing">
                                <img bgcolor="#F2F2F2" width="45" height="12" style="max-height: 12" src="'.$this->logoFooter.'" alt="footer 2" />
                            </td>
                        </tr>';
                }
            }
        

            if (isset($item['isBeforeLast']) && $item['isBeforeLast'] == true){
                $total = 155;
                $html .='
                    <tr bgcolor="#F2F2F2" height="'.$total.'" class="noSpacing">
                        <td colspan="7" height="'.$total.'"></td>
                    </tr>';
            }
        }
        
        return $html;
    }

    public function lastTable($tableHeight){
        $total = (350 - $tableHeight);
        return '';
    }


    public function makeBudgetBody($body) {
        $user = (Usuario::on(JWTAuth::country())->where('IDUsuario', JWTAuth::id()))->first();
        $this->decimals = $user->CantidadDecimales ?? 2;
        $this->theme = (JWTAuth::country() == 'ar') ? $user->TemplateFc : 'default';

        $observations =
            isset($body['footer']['observations'])
                ? $body['footer']['observations']
                : $user->ObservacionesPresupuestos;

        if ($observations == '<montopresupuesto>')
            $observations = $body['footer']['total'];
        
        unset($body['footer']['observations']);
        
        return [
            'header' => [
                'user' => $this->makeUserData($user),
                'person' => [
                    'businessName' => $body['header']['person']['businessName'] ?? '',
                    'province' =>
                        (Province::select('Nombre')->where('IDProvincia', $body['header']['person']['provinceId'])->first())?->Nombre ?? '',
                    'city' =>
                        (City::select('Nombre')->where('IDCiudad', $body['header']['person']['cityId'])->first())?->Nombre ?? '',
                    'addres' => $body['header']['person']['addres'] ?? '',
                    'phone' => $body['header']['person']['phone'] ?? '',
                    'ivaCondition' => config('previewpdf.ivaCondition.' .$body['header']['person']['ivaCondition']),
                    'documentType' => $body['header']['person']['documentType'] ?? '',
                    'documentNº' => $body['header']['person']['documentNº'] ?? '',
                    'seller' => $body['header']['person']['seller'] ?? '',
                    'salesCondition' => $body['header']['person']['salesCondition'] ?? '',
                 ],
                'budget' => $body['header']['budget'],
             ],
             'budgets' => $body['budgets'],
             'footer' => [
                ...$body['footer'],
                'observations' => $observations ?? '',
                'ivas'=> $this->makeIvas($body['budgets'])
             ],
         ];
    }

    private function makeIvas($budgets){
        $ivas = [];
        foreach ($budgets as $budget) {
            $amount = CalculateService::calculatePriceWithIva($budget['unitPrice'], $budget['iva']);
            
            if(isset($budget['iva']))$iva = number_format($budget['iva'],2, ',', '');

            if(isset($ivas[$iva])) $ivas[$iva] += $amount;
            else $ivas[$iva] = $amount;
        }
        
        return $ivas;
    }

}