<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Models\City;
use App\Models\Province;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BudgetRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use Carbon\Carbon;

class RemittancesPreviewService extends Service {
    private int $decimals;
    private string $theme;


    public function makeRemittance($id){
        $repository = (new BudgetRepository)->getBudget($id);
        if (!$repository) throw new ContabiliumException('BUDGET_NOT_FOUND');
        $this->decimals = $repository->user->CantidadDecimales ?? 2;
        $this->theme = (JWTAuth::country() == 'ar') ? $repository->user->TemplateFc : 'default';

        return [
            'personalized' => !in_array($this->theme, array_keys(config('previewpdf.budget.template'))),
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
            'budgets' => $this->makeRemittanceDetails($repository->budgetDetails),
            'footer' => $this->makeFooter($repository),
        ];
    }
    

    private function makeUserData($user) : array {
        return [
            'businessName' => $user->RazonSocial ?? '',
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
        if(($type = $person->TipoDocumento) == 'CUIT' && ($document = $person->NroDocumento) != '')
            $document = str_replace('-', '', $document);
        
        return [
            'businessName' => $person->RazonSocial ?? '',
            'province' => $person->province?->Nombre ?? '',
            'addres' => $person->Domicilio ?? '',
            'city' => $person->city?->Nombre ?? '',
            'phone' => $person->Telefono ?? '',
            'ivaCondition' =>
                // En base a .NET Revisar
                isset($person->CondicionIva)
                    ? config('previewpdf.ivaCondition.'.$person->CondicionIva)
                    : 'Consumidor Final',
            'documentType' => $type ?? '',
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

        if ($vps = $this->userVPS() > 0) $netAmount = $netAmount * $vps;
        unset($vps);

        //Revisar
        $observations =
            $repository->Observaciones
                ? $repository->Observaciones
                : $repository->user->ObservacionesPresupuestos;

        return [
            'currencySymbol' => $repository->currency->currencyBase->CodigoMoneda,
            'netAmount' => $netAmount,
            'quantity' => $repository->budgetDetails->sum('Cantidad'),
            'observations' => $observations,
        ];
    }

    private function userVPS() : int|float {
        $userConfig = (new ConfiguracionUsuarioRepository(JWTAuth::id(), JWTAuth::country()))->getVPS();
        $value = $userConfig->Valor ?? 0;
        return is_numeric($value) ? $value : 0;
    }

    private function makeRemittanceDetails($remittance) : array {
        foreach ($remittance as $remittanceDetails){
            $details[] = [
                'description' =>  $remittanceDetails->Concepto,
                'quantity' =>  $remittanceDetails->Cantidad,
                'code' =>  $remittanceDetails->concept->Codigo ?? '',
            ];
        }
        return $details;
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
                .itemsTableBody { border-bottom: 1px solid #D9D9D9; }
                .footer { background-color: #D9D9D9; padding: 10px; text-align: center; }
                .total { font-size: 9px; text-align: right; }
                .footerTable { background-color: #F2F2F2 }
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
                .footerNumber { font-size: 10px, line-height: 10px, margin:0; padding: 0; }
                .footerSignature { font-size: 11px, line-height: 10px, fontWeight: 600, margin:0; padding: 0; }
            </style>';
    }


    public function htmlHeader($header){
        //Hay 3 tipos de datos [user], [person], [budget]
        $logo = '';
        if (!empty($header['user']['logo'])){
            $domain = env(strtoupper(JWTAuth::country()).'_DOMAIN');
            $logo = 'https://'.$domain.'/static/images/'.$header['user']['logo'];
        }

        $documentType = (JWTAuth::country() == 'cl') ? 'RUT' : 'CUIT';
        $budgetName = (JWTAuth::country() == 'cl') ? 'Remito' : 'Remito';

        $html = '
            <table class="headerTable">
                <tr class="noSpacing" margin="0" padding="0" height="5">
                    <td width="248" height="5" class="noSpacing"></td>
                    <td valign="middle" height="5" width="55" align="center" class="codeCell noSpacing"></td>
                    <td width="248" height="5" align="right" class="noSpacing"></td>
                </tr>
                <tr height="20" class="headerTableRow">
                    <td rowspan="3" width="248" height="45" class="headerTableData">
                        <img style="max-height: 45px" src="'.$logo.'" alt="logo de Contabilum" width="180">
                    </td>
                    <td valign="middle" height="35" width="55" rowspan="3" align="center" class="codeCell"><p style="font-size: 18px; line-height: 1">R <br><span style="font-size: 9px; line-height: 1"> Cod. 91</span> </p></td>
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

                    <td colspan="2" align="right" class="headerTableData"><p class="budgetNumber">Fecha:'.$header['budget']['dischargeDate'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['user']['businessName'].' <br>'.$header['user']['addres'].'</p> </td>
                    <td align="right" class="headerTableData"><p>Validez: '.$header['budget']['validityDate'].'</p></td>
                </tr>
                <tr class="headerTableRow">
                    <td class="headerTableData"><p>'.$header['user']['province'].' '.$header['user']['city'].'</p></td>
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
                    <td class="infoTableData" colspan="2"><p>Domicilio '.$header['person']['addres'].'  Tel '.$header['person']['phone'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData"><p>Ubicación '.$header['person']['province'].' '.$header['person']['city'].'</p></td>
                    <td class="infoTableData"><p>'.$header['person']['documentType'].' : '.$header['person']['documentNº'].'</p></td>
                </tr>
                <tr  class="infoTableRow">
                    <td class="infoTableData"><p>Condición de venta '.$header['person']['salesCondition'].'</p></td>
                    <td class="infoTableData"><p>Condición de IVA: '.$header['person']['ivaCondition'].'</p></td>
                </tr>
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
            </table>';
        
        return preg_replace("/[\r\n|\n|\r]+/", '', $html);
    }


    public function htmlFooter($footer){
        $total = number_format(round($footer['netAmount'], $this->decimals), $this->decimals, ',', '.');
        $symbol = $footer['currencySymbol'];

        return '
            <table class="footerTable">
                <tr class="noSpacing" margin="0" height="5">
                    <td class="noSpacing" margin="0" height="5"></td>
                </tr>
                <tr>
                    <td height="10" align="left" class="footerTableData"><p class="footerNumber">Cantidad total: '.$footer['quantity'].'</p></td>
                </tr>
                <tr>
                    <td height="10" align="left" class="footerTableData"><p class="footerNumber">VPS: '.$symbol.' '.$total. '</p></td>
                </tr>
                <tr>
                    <td height="80" class="footerTableData"><p style="font-size: 8px">'.nl2br($footer['observations']).'</p></td>
                </tr>
                <tr>
                    <td height="30" align="right" class="footerTableData"><b class="footerSignature">Recibí conforme_________________________</b></td>
                </tr>
            </table>';
    }


    public function htmlItems($items){
        $html = '
            <table cellpadding="3" class="itemsTable itemsTableBody">
                <thead class="itemsTableHead">
                    <tr class="itemsTableRow">
                        <th width="60" color="white" align="center" class="itemsTableHeader">Cantidad</th>
                        <th width="110" color="white" align="center" class="itemsTableHeader">Código</th>
                        <th width="382" color="white" align="center" class="itemsTableHeader">Descripción</th>
                    </tr>
                </thead>
            <tbody height="650" class="itemsTableBody">
                 <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="60" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="110" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="382" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>';
        
        $noTable = isset($items['noTable']) ? $items['noTable'] : 0;
        unset($items['noTable']);
        foreach ($items as $item) {
            $code = $item['code'] ?? '';
            
            $html .= '
                <tr height="'.$item['itemHeight'].'" valign="middle"  class="itemsTableRow">
                    <td height="'.$item['itemHeight'].'" width="60" valign="middle" align="center" class="itemsTableData">'.$item['quantity'].'</td>
                    <td width="110" height="'.$item['itemHeight'].'" valign="middle" align="center" class="itemsTableData">'.$code.'</td>
                    <td width="382" height="'.$item['itemHeight'].'" valign="middle" align="center" class="itemsTableData last">'.$item['description'].'</td>
                </tr>';
            
            if ($item == end($items)){
                $isPenultimo = isset($item['isPenultimo']) && $item['isPenultimo'] == true;
                $isUltimo = isset($item['isUltimo']) && $item['isUltimo'] == true;
            
                $footerItemHeight = ($isPenultimo || $isUltimo) ? 155 : 0;
                $total = (525 - ($item['tableHeight'] + $footerItemHeight));
                //if($isUltimo) dd($total, $item['tableHeight'], $footerItemHeight);
                $html .='
                    <tr height="'.$total.'" class="itemsTableRow">
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData lastItemBorder"></td>
                        <td height="'.$total.'" class="noSpacing itemsTableData last lastItemBorder"></td>
                    </tr>';
            }
            if ($item == end($items) && !isset($item['isUltimo'])){
                $footerLogo = resource_path('pdfPreview/footer-logo.png');

                $html .='
                     <tr height="12" class="noSpacing">
                        <td colspan="7" height="12" class="noSpacing">
                            <img bgcolor="#F2F2F2" width="45" height="12" style="max-height: 12" src="'.$footerLogo.'" alt="logo de Contabilum">
                        </td>
                    </tr>';
            }
            if (isset($item['isPenultimo']) && $item['isPenultimo'] == true){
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
}
