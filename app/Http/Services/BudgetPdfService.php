<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Models\City;
use App\Models\Concept;
use App\Models\Currency;
use App\Models\CurrencyBase;
use App\Models\Persona;
use App\Models\Province;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BudgetRepository;
use App\Traits\fileManagementTrait;
use Carbon\Carbon;
use Luecano\NumeroALetras\NumeroALetras;

class BudgetPdfService {
    private int $decimals;
    private string $theme;
    private $logoFooter = '';

    private string $ivaCondition = '';

    use fileManagementTrait;

    public function __construct(){
        $this->logoFooter = public_path('images/footer-logo.png');
    }

    public function makeBudget($id){
        $repository = (new BudgetRepository)->getBudget($id);
        if (!$repository) throw new ContabiliumException('BUDGET_NOT_FOUND');

        $this->decimals = $repository->user->CantidadDecimales ?? 2;
        $this->theme = (JWTAuth::country() == 'ar') ? $repository->user->TemplateFc : 'default';

        $this->ivaCondition = $repository->user->CondicionIva ?? '';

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

        $observations = $this->makeObservations(
                $repository->currency->IDMonedaBase,
                $repository->Observaciones ?? '',
                $repository->ImporteTotalNeto,
                $repository->TipoDeCambio
        );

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
            $subtotal = $budgetDetails->PrecioUnitario * $budgetDetails->Cantidad;

            $amount = ($subtotal * ($budgetDetails->Iva / 100));
            $bonus = 0;

            if(isset($budgetDetails->Bonificacion)) {
                //Calculo la bonificaciòn
                $amount -= ($amount * ($budgetDetails->Bonificacion / 100));
                $bonus = number_format($budgetDetails->Bonificacion,2, '.', '');
            }

            $iva = 0;
            if(isset($budgetDetails->Iva)) $iva = $budgetDetails->Iva;

            if(isset($ivas["$iva"])) $ivas["$iva"] += $amount;
                else $ivas["$iva"] = $amount;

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
                .table { width: "100%"; border-collapse: collapse; margin: 0px; padding: 0xp 5px 0xp 10px }
                table { border-collapse: collapse; margin: 0px; }
                th, td { padding: 0px; margin: 0px; text-align: left; }
                tr { padding: 0px; margin: 0px;}
                h1 { margin: 0px; }
                p { margin: 0px;  font-size: 9px; line-height: 1.4 }
                .headerTable { background-color:  }
                .infoTable { padding: 0xp 5px 0xp 10px; }
                .infoTableData { height: 15 }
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
                .footerTableNumber { height: 10px }
                .budgetTitle { font-size: 12px }
                .budgetNumber { font-size: 13px !important }
                .budgetDate { font-size: 11px !important }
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
            $border = $this->theme === 'minimal' ? '2px solid #D9D9D9' : 'none';
            $bgColor = $this->theme === 'minimal' ? 'white' : '#D9D9D9';
            $html = '
            <style>
                * { box-sizing: border-box; }
                body { font-family: Arial, sans-serif; margin: 0px, padding: 0px }
                .header { background-color: '.config('previewpdf.budget.template.'.$this->theme).'; padding: 0px , margin: 0px}
                .content { margin: 0px; background-color: #fff; }
                .table { width: "100%"; border-collapse: collapse; margin: 0px; padding: 0xp 5px 0xp 10px }
                table { border-collapse: collapse; margin: 0px; }
                th, td { padding: 0px; margin: 0px; text-align: left; }
                tr { padding: 0px; margin: 0px;}
                h1 { margin: 0px; }
                p { margin: 0px;  font-size: 9px; line-height: 1.4 }
                .border { border: '.$border.' }
                .middleBorder { border-left: '.$border.'; border-right: '.$border.'; }
                .headerTable { background-color: '.config('previewpdf.budget.template.'.$this->theme).' }
                .topHeaderTable { padding: 0xp 5px 0xp 10px; }
                .infoTable { padding: 0xp 5px 0xp 10px; background-color: '.$bgColor.'; }
                .infoTableData { padding: 0px, margin: 0px; height: 15px }
                .headerTableRow { margin: 0px, padding: 0px, }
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
                .budgetDate { font-size: 11px !important }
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
        // Procesa logo y obtiene base64 + dimensiones finales
        $logoBase64 = '';
        $logoWidth = 180;
        $logoHeight = 35;
        if (!empty($header['user']['logo'])){
            $fileLogo = $this->getUserLogo($header['user']['logo'], JWTAuth::country(), 'pdf');
            $processed = $this->processLogoBase64($fileLogo, 180, 35);
            $logoBase64 = $processed['base64'] ?? '';
            $logoWidth = $processed['width'] ?? $logoWidth;
            $logoHeight = $processed['height'] ?? $logoHeight;
        }

        $squareLetter = (JWTAuth::country() == 'cl') ? 'C' : 'X';

        $documentType = '';
        switch(JWTAuth::country()) {
            case 'cl':
            case 'uy':
                $documentType = 'RUT';
                break;
            case 'py':
                $documentType = 'RUC';
                break;
            default:
                $documentType = 'CUIT';
                break;

        }

        //$documentType = (JWTAuth::country() != 'ar') ? 'RUT' : 'CUIT';

        $budgetName = (JWTAuth::country() == 'cl') ? 'Cotización' : 'Presupuesto';
        $startActivities = (JWTAuth::country() == 'ar') ? "<p>Inicio de actividades: ".$header['user']['startActivities']."</p>": '';

        //Person
        $city = $header['person']['city'] != 'SIN IDENTIFICAR' ? $header['person']['city'] : '';
        $floor = isset($header['person']['floor']) ? $header['person']['floor'] : '';
        $documentLine = $header['person']['documentNº'] ? '<p>'.$header['person']['documentType'].' : '.$header['person']['documentNº'].'</p>' : '';
        $seller = $header['person']['seller'] ? "Vendedor: ".$header['person']['seller'] : '';

        $html = '
            <table height="5" cellspacing="0" cellpadding="0">
                <tr height="5" class="noSpacing"><td height="5" class="noSpacing"></td></tr>
            </table>
            <table cellspacing="0" cellpadding="0" class="headerTable border">
                <tr class="noSpacing">
                    <td class="noSpacing">
                        <table class="headerTable">
                            <tr height="20" class="headerTableRow topHeaderTable">
                                <td rowspan="2" width="242" height="35" class="noSpacing">
                                    <table><tr><td height="10" class="noSpacing"></td></tr></table>
                                    <img width="'.$logoWidth.'" height="'.$logoHeight.'" src="'.$logoBase64.'" alt="logo"  />
                                </td>
                                <td valign="middle" height="35" width="52" align="center" rowspan="3" class="codeCell" style="padding: 0; margin: 0;">
                                    <table align="center" width="52" cellspacing="0" cellpadding="0" padding="0" margin="0">
                                        <tr height="10" align="center">
                                            <td width="2" align="center" height="10" class="noSpacing"></td>
                                            <td valign="middle" width="32" height="10" align="center" class="noSpacing"></td>
                                            <td width="7" align="center" height="10" class="noSpacing"></td>
                                        </tr>
                                        <tr align="center">
                                            <td width="2" align="center" class="noSpacing"></td>
                                            <td align="center" width="32"><p style="font-size: 18px; line-height: 1">'.$squareLetter.'</p></td>
                                            <td width="7" align="center" class="noSpacing"></td>
                                        </tr>
                                        <tr height="5" align="center">
                                            <td width="2" align="center" height="5" class="noSpacing"></td>
                                            <td valign="middle" width="32" height="5" align="center" class="noSpacing"></td>
                                            <td width="7" align="center" height="5" class="noSpacing"></td>
                                        </tr>
                                        <tr align="center">
                                            <td width="2" align="center" class="noSpacing"></td>
                                            <td align="center" width="32"><p style="font-size: 18px; line-height: 1"><span style="font-size: 9px; line-height: 1"> Cod. P</span></p></td>
                                            <td width="7" align="center" class="noSpacing"></td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="242" align="right" class="headerTableData">
                                    <table>
                                        <tr><td height="10" class="noSpacing"></td></tr>
                                        <tr><td align="right"><p class="budgetTitle">'.$budgetName.'</p></td></tr>
                                    </table>
                                </td>
                                <td width="8" class="noSpacing"></td>
                            </tr>
                            <tr class="headerTableRow">
                                <td align="right" class="headerTableData"><p class="smallFont">Original</p></td>
                                <td width="8" class="noSpacing"></td>
                            </tr>
                            <tr class="noSpacing" margin="0" height="10">
                                <td colspan="3" class="noSpacing" margin="0" height="10" colspan="2"></td>
                            </tr>
                        </table>
                        <table cellspacing="0" cellpadding="0" class="headerTable">
                            <tr class="headerTableRow">
                                <td class="noSpacing" width="4"></td>
                                <td width="266" class="headerTableData"></td>
                                <td width="266" align="right" class="headerTableData"><p class="budgetNumber">Nº: '.$header['budget']['Nº'].'</p></td>
                                <td class="noSpacing" width="5"></td>
                            </tr>
                            <tr class="headerTableRow separator">
                                <td class="noSpacing" width="4"></td>
                                <td class="headerTableData"><p>'.$header['user']['businessName'].'</p></td>
                                <td align="right" class="headerTableData"><p class="budgetDate">Fecha:'.$header['budget']['dischargeDate'].'</p></td>
                                <td class="noSpacing" width="5"></td>
                            </tr>
                            <tr class="headerTableRow">
                                <td class="noSpacing" width="4"></td>
                                <td class="headerTableData"><p>'.$header['user']['addres'].'</p></td>
                                <td align="right" class="headerTableData"><p>Validez: '.$header['budget']['validityDate'].'</p></td>
                                <td class="noSpacing" width="5"></td>
                            </tr>
                            <tr class="headerTableRow">
                                <td class="noSpacing" width="4"></td>
                                <td class="headerTableData"><p>'.$header['user']['city'].' '.$header['user']['province'].'</p></td>
                                <td align="right" class="headerTableData"><p>'.$documentType.': '.$header['user']['cuit'].'</p></td>
                                <td class="noSpacing" width="5"></td>
                            </tr>
                            <tr class="headerTableRow">
                                <td class="noSpacing" width="4"></td>
                                <td class="headerTableData"><p>Tel.: '.$header['user']['phone'].'</p></td>
                                <td align="right" class="headerTableData"></td>
                                <td class="noSpacing" width="4"></td>
                            </tr>
                            <tr class="headerTableRow">
                                <td class="noSpacing" width="4"></td>
                                <td class="headerTableData"><p>'.$header['user']['ivaCondition'].'</p></td>
                                <td align="right" class="headerTableData">'.$startActivities.'</td>
                                <td class="noSpacing" width="5"></td>
                            </tr>
                            <tr class="noSpacing" margin="0" height="5">
                                <td class="noSpacing" width="4"></td>
                                <td class="noSpacing" margin="0" height="5" colspan="2"></td>
                                <td class="noSpacing" width="5"></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            
            
            <!-- Person -->
            <table class="infoTable middleBorder">
                <tr height="5"  class="infoTableRow noSpacing">
                    <td align="right" class="infoTableData noSpacing" height="5" colspan="2"></td>
                </tr>
                 <tr class="infoTableRow">
                    <td align="right" class="infoTableData" colspan="2"><p>'.$seller.'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData" colspan="2"><p>Razón social '.$header['person']['businessName'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData" colspan="2"><p>Domicilio '.$header['person']['addres'].' '.$floor.' Tel '.$header['person']['phone'].'</p></td>
                </tr>
                <tr class="infoTableRow">
                    <td class="infoTableData"><p>Ubicación '.$header['person']['province'].' '.$city.'</p></td>
                     <td class="infoTableData">'.$documentLine.'</td>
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
                : '<table height="15">
                    <tr height="15" class="noSpacing">
                        <td colspan="7" align="center" height="15" class="noSpacing">
                            <img width="65" height="15" style="max-height: 15" src="'.$this->logoFooter.'" alt="footer 1" />
                        </td>
                    </tr>
                  </table>';

        $bonus = $this->totalHTMLMake(number_format(round($footer['bonus'], $this->decimals), $this->decimals, ',', '.'), $symbol, 'Bonificación');

        $netAmount = $this->totalHTMLMake($footer['netAmount'], $symbol, 'Importe Neto Gravado');

        $ivaAmount = $this->totalHTMLMake($footer['ivaAmount'], $symbol, 'IVA');

        $nonTaxed = $this->totalHTMLMake(number_format(round($footer['nonTaxed'], $this->decimals), $this->decimals, ',', '.'), $symbol, 'No Gravado/Exento');


        return '
            <table class="footerTable">
                <tr class="noSpacing" margin="0" height="5">
                    <td colspan="2" class="noSpacing" margin="0" height="5" colspan="2"></td>
                </tr>
                <tr class="noSpacing" margin="0" height="200">
                    <td padding="0" margin="0" style="padding: 0" height="125">
                        <table padding="0" margin="0" style="padding: 0 !important">
                            <tr><td class="footerTableData"><p>Son ' . $symbolDescription .' ' . $toText . '</p></td></tr>
                            <tr><td class="footerTableData"><p style="font-size: 8px">'.nl2br($footer['observations']).'</p></td></tr>
                        </table>
                    </td>
                    <td padding="0" margin="0" style="padding: 0 !important">
                        <table padding="0" margin="0" style="padding: 0">
                            ' . $bonus . $netAmount . $nonTaxed . '
                            ' . $this->ivasFooter($footer) . '
                        </table>
                    </td>
                </tr>
                 <tr>
                    <td class="footerTableData"></td>
                    <td align="right" class="footerTableData"><p  class="budgetNumber">Importe Total: '.$symbol.' '.$total. '</p></td>
                </tr>
            </table>' . $logoFooter;
    }

    private function totalHTMLMake($footer, $symbol, $title){
        return !(int)$footer ? ''
                             : '<tr><td height="12" align="right" class="footerTableNumber"><p>'. $title .': '. $symbol.' '. $footer .'</p></td></tr>';
    }

    private function ivasFooter($values = null) : string {
        // Verifica si no hay valores de IVA
        if (!$values['ivas']) return '<td align="right" class="footerTableData"><p></p></td>';

        $html = '';

        foreach ($values['ivas'] as $key => $value) {
            $iva = !is_numeric($key) ? CalculateService::StrToNumConverter($key) : (float)$key;
            if ($iva == 0) continue; // Omitir este caso

            $total = number_format(round($value, $this->decimals), $this->decimals, ',', '.');
            $iva = number_format($iva, 1, ',', '');
            // Generar la fila de IVA
            $html .= '
            <tr>
                <td height="12" align="right" class="footerTableData"><p>IVA '.$iva.'%: '.$values['currencySymbol'].' '.$total.'</p></td>
            </tr>';
        }

        return $html;
    }


    public function htmlItems($items, $personalized){
        $tableWidth = $personalized
                    ? config('previewpdf.budget.tableWidth.personalized')
                    : config('previewpdf.budget.tableWidth.default');

        $html = $personalized ? '
        <table cellpadding="3" class="itemsTable itemsTableBody">
            <thead class="itemsTableHead">
                <tr class="itemsTableRow">
                    <th width="'.$tableWidth['quantityWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                    <th width="'.$tableWidth['codeWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                    <th width="'.$tableWidth['descriptionWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                    <th width="'.$tableWidth['unitPriceWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                    <th width="'.$tableWidth['ivaWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                    <th width="'.$tableWidth['bonusWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                    <th width="'.$tableWidth['totalWidth'].'" color="white" align="center" class="itemsTableHeader"></th>
                </tr>
            </thead>
            <tbody height="650" class="itemsTableBody">
                 <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="'.$tableWidth['quantityWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['codeWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['descriptionWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['unitPriceWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['ivaWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['bonusWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['totalWidth'].'" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>
        ' : '
            <table cellpadding="3" class="itemsTable itemsTableBody">
                <thead class="itemsTableHead">
                    <tr class="itemsTableRow">
                        <th width="'.$tableWidth['quantityWidth'].'" color="white" align="center" class="itemsTableHeader">Cantidad</th>
                        <th width="'.$tableWidth['codeWidth'].'" color="white" align="center" class="itemsTableHeader">Código</th>
                        <th width="'.$tableWidth['descriptionWidth'].'" color="white" align="center" class="itemsTableHeader">Descripción</th>
                        <th width="'.$tableWidth['unitPriceWidth'].'" color="white" align="center" class="itemsTableHeader">Precio unitario</th>
                        <th width="'.$tableWidth['ivaWidth'].'" color="white" align="center" class="itemsTableHeader">IVA</th>
                        <th width="'.$tableWidth['bonusWidth'].'" color="white" align="center" class="itemsTableHeader">Bonif.</th>
                        <th width="'.$tableWidth['totalWidth'].'" color="white" align="center" class="itemsTableHeader">Importe</th>
                    </tr>
                </thead>
            <tbody height="650" class="itemsTableBody">
                 <tr class="noSpacing itemsTableRow" margin="0" height="10">
                    <td width="'.$tableWidth['quantityWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['codeWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['descriptionWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['unitPriceWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['ivaWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['bonusWidth'].'" class="noSpacing itemsTableData" margin="0" height="10"></td>
                    <td width="'.$tableWidth['totalWidth'].'" class="noSpacing itemsTableData last" margin="0" height="10"></td>
                </tr>';

        $noTable = isset($items['noTable']) ? $items['noTable'] : 0;
        unset($items['noTable']);
        foreach ($items as $item) {

            //Se caulcula el precio unitario en base al iva
            $unitPrice  = ($item['iva'] ?? 0)
                        //Si el producto tiene IVA > 0
                        ? CalculateService::calculatePriceWithIva($item['unitPrice'], $item['iva']) * $item['quantity']
                        //Si el producto no tiene IVA o IVA es 0
                        : $item['unitPrice'] * $item['quantity'];

            $code = $item['code'] ?? '';

            $bonus = CalculateService::calculateBonus($unitPrice, $item['bonus']);

            //Se calcula el importe en base a el bonus
            $total  = ($item['bonus'] > 0) ? ($unitPrice - $bonus) : $unitPrice;

            $unitPriceNumber = number_format(round($unitPrice, $this->decimals), $this->decimals, ',', '.');
            if (is_numeric($total)) $totalNumber = number_format(round($total, $this->decimals),$this->decimals, ',', '.');

            // Para usuarios de Chile o cuando la condición de IVA no es 'MO', 'EX' o 'PEQUY',
            // se debe mostrar el precio unitario sin IVA y el importe total con IVA
            if (JWTAuth::country() == 'cl' || !in_array($this->ivaCondition, ['MO', 'EX', 'PEQUY']))
                $unitPriceNumber = number_format(round($item['unitPrice'], $this->decimals), $this->decimals, ',', '.');

            $bonusHtml = rtrim(rtrim(number_format($item['bonus'], 2, ',', ''),'0'), ',');
            $html .= '
                <tr height="'.$item['itemHeight'].'" valign="middle"  class="itemsTableRow">
                    <td width="'.$tableWidth['quantityWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="center" class="noSpacingItem itemsTableData">'.$item['quantity'].'</td>
                    <td width="'.$tableWidth['codeWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="center" class="noSpacingItem itemsTableData">'.$code.'</td>
                    <td width="'.$tableWidth['descriptionWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="left" class="noSpacingItem itemsTableData">'.$item['description'].'</td>
                    <td width="'.$tableWidth['unitPriceWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData">'.$unitPriceNumber.'</td>
                    <td width="'.$tableWidth['ivaWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData">'.number_format($item['iva'], 1, ',', '').' % </td>
                    <td width="'.$tableWidth['bonusWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData">'.$bonusHtml.' %</td>
                    <td width="'.$tableWidth['totalWidth'].'" height="'.$item['itemHeight'].'" valign="middle" align="right" class="noSpacingItem itemsTableData last">'.$totalNumber.'</td>
                </tr>
                ';

            if ($item == end($items)){
                $isBeforeLast = isset($item['isBeforeLast']) && $item['isBeforeLast'] == true;
                $isLast = isset($item['isLast']) && $item['isLast'] == true;

                $footerItemHeight = ($isBeforeLast || $isLast) ? 155 : 0;

                //El usuario de CBL tiene un template con un tamaño distinto a los pdfs de los
                //usuarios productivos, por esto se le fuerza el alto.
                //Se debería quitar a futuro
                $totalItemHeight = ($personalized && JWTAuth::id() != 26) ? 535 : 515;
                $total = ($totalItemHeight - ($item['tableHeight'] + $footerItemHeight));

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
                if ($item == end($items) && !isset($item['isBeforeLast']) && !isset($item['isLast'])){
                    $html .='
                         <tr height="15" class="noSpacing">
                            <td align="center" colspan="7" height="15" class="noSpacing">
                                <img bgcolor="#F2F2F2" width="65" height="15" style="max-height: 12" src="'.$this->logoFooter.'" alt="footer 2" />
                            </td>
                        </tr>';
                }
            }

            if (!$personalized && isset($item['isBeforeLast']) && $item['isBeforeLast'] == true) {
                $total = 155;
                $html .= '
                    <tr bgcolor="#F2F2F2" height="' . $total . '" class="noSpacing">
                        <td colspan="7" height="' . $total . '"></td>
                    </tr>';

                $html .= '
                    <tr height="15" class="noSpacing">
                       <td align="center" colspan="7" height="15" class="noSpacing">
                           <img bgcolor="#F2F2F2" width="65" height="15" style="max-height: 12" src="' . $this->logoFooter . '" alt="footer 2" />
                       </td>
                   </tr>';
            }
        }

        return $html;
    }

    public function lastTable($tableHeight){
        $total = (350 - $tableHeight);
        return '';
    }


    private function makeFooterBody($items) : array {
        $items = collect($items);

        $netAmount = $items->where('iva', '>', 0)->sum(function ($bd) {
            $subtotal = $bd['unitPrice']; // Correct key names
            if ($bd['bonus'] > 0) {
                $subtotal = $subtotal - ($subtotal * $bd['bonus'] / 100);
            }
            return $bd['quantity'] * $subtotal;
        });

        $iva = $items->sum(function ($x) {
            return (($x['unitPrice'] * (1 - $x['bonus'] / 100)) * ($x['iva'] / 100)) * $x['quantity'];
        });

        $nonTaxed = $items->where('iva', 0)->sum(function ($bd) {
            $subtotal = $bd['unitPrice'];
            if ($bd['bonus'] > 0) {
                $subtotal = $subtotal - ($subtotal * $bd['bonus'] / 100);
            }
            return $bd['quantity'] * $subtotal;
        });

        $bonus = $items->where('bonus', '>', 0)->sum(function ($bd) {
            $unitPrice = $bd['iva'] > 0 ? CalculateService::calculatePriceWithIva($bd['unitPrice'], $bd['iva'])
                                        : $bd['unitPrice'];

            return $bd['quantity'] * (($unitPrice * $bd['bonus']) / 100);
        });

        return [
            'netAmount' => number_format($netAmount, $this->decimals, ',', '.'),
            'nonTaxed' => $nonTaxed,
            'iva' => ($items->first())['iva'], // Correct key
            'ivaAmount' => number_format($iva, $this->decimals, ',', '.'),
            'bonus' => $bonus,
        ];
    }

    private function calculateBodyItemsExchangePrice($items, $currencyId, $exchangeRate) {
        foreach ($items as &$item) {
            $concept = Concept::find($item['conceptId']);
            //Cambio de divisas si tiene conceptId
            if (!is_null($item['conceptId'])) {
                //Moneda dif entre presupuesto e item se realiza la modif
                if ($currencyId != $concept->IDMoneda) {
                    $currencyConcept = Currency::with('currencybase')->find($concept->IDMoneda);

                    //Conversion a tipo de cambio
                    if ($currencyConcept->currencybase->CodigoMoneda == 'U$S') { //De Dolar a Peso
                        $item['unitPrice'] = $item['unitPrice'] * $exchangeRate;
                    } else { //De Peso a Dolar
                        $item['unitPrice'] = $item['unitPrice'] / $exchangeRate;
                    }
                }
            }
        }
        return $items;
    }

    public function makeBudgetBody($body) {
        $user = (Usuario::on(JWTAuth::country())->where('IDUsuario', JWTAuth::id()))->first();
        $this->decimals = $user->CantidadDecimales ?? 2;
        $this->theme = (JWTAuth::country() == 'ar') ? $user->TemplateFc : 'default';
        $businessName = $body['header']['person']['businessName']; // Asegúrate de que este valor es correcto
        $person = Persona::where('RazonSocial', $businessName)->first();
        $observation = $body['footer']['observations'] ?? '';
        $currencyBudgetDefault = Currency::where('IDMoneda', $body['footer']['currencyId'])->first()->IDMonedaBase;

        $observations = $this->makeObservations(
                $currencyBudgetDefault,
                $observation,
                $body['footer']['total'],
                $body['footer']['exchangeRate']
        );

        $reCalculatedItems = $this->calculateBodyItemsExchangePrice($body['budgets'], $body['footer']['currencyId'], $body['footer']['exchangeRate']);
        return [
            'personalized' => !in_array($this->theme, array_keys(config('previewpdf.budget.template'))),
            'template' => $this->theme,
            'header' => [
                'user' => $this->makeUserData($user),
                'person' => [
                    'businessName' => $person->RazonSocial ?? '',
                    'province' => $person && $person->IDProvincia
                        ? (Province::select('Nombre')->where('IDProvincia', $person->IDProvincia)->first()?->Nombre ?? '')
                        : '',
                    'city' => $person && $person->IDCiudad
                        ? (City::select('Nombre')->where('IDCiudad', $person->IDCiudad)->first()?->Nombre ?? '')
                        : '',
                    'addres' => $person->Domicilio ?? '',
                    'phone' => $person->Telefono ?? '',
                    'ivaCondition' => $person && $person->CondicionIva
                        ? config('previewpdf.ivaCondition.' . $person->CondicionIva)
                        : null,
                    'documentType' => $person->TipoDocumento ?? '',
                    'documentNº' => $person->NroDocumento ?? '',
                    'seller' => $body['header']['person']['seller'] ?? '',
                    'salesCondition' => $body['header']['person']['salesCondition'] ?? '',
                 ],
                'budget' => $body['header']['budget'],
             ],
             'budgets' => $reCalculatedItems,
             'footer' => [
                ...$body['footer'],
                ...$this->makeFooterBody($reCalculatedItems),
                'observations' => $observations ?? '',
                'ivas'=> $this->makeIvas($reCalculatedItems)
             ],
         ];
    }


    private function makeIvas($budgetItems) {
        $ivas = [];
        foreach ($budgetItems as $budgetItem) {
            // Asegúrate de que la clave 'iva' está definida y no sea null
            if (isset($budgetItem['iva'])) {
                // Calcula el precio total con IVA
                $subtotal = $budgetItem['unitPrice'] * $budgetItem['quantity'];
                $amount = CalculateService::calculateIva($subtotal, $budgetItem['iva']);

                if (isset($budgetItem['bonus'])) $amount -= ($amount * ($budgetItem['bonus'] / 100));

                // Formatea el IVA
                $iva = number_format($budgetItem['iva'], 2, '.', '');

                // Suma el monto al IVA correspondiente
                if (isset($ivas["$iva"])) $ivas["$iva"] += $amount;
                else $ivas["$iva"] = $amount;

            }
        }

        return $ivas;
    }

    private function makeObservations(int $currencyBudgetDefault, ?string $observation, float $ImporteTotalNeto, float $TipoDeCambio){
        if ($observation) $observation = substr($observation, 0,500);

        //Moneda por defecto del usuario
        $currencyUserDefault = (int)JWTAuth::user()->currencies->where('PorDefecto',1)->first()->IDMonedaBase;

        //Moneda por defecto por pais
        $currencyId = CurrencyBase::on(JWTAuth::country())
                ->where('CodigoMoneda', config('countries.currency.' . JWTAuth::country()))
                ->first()
                ->IDMonedaBase;

        //Observación multimoneda
        if ($currencyBudgetDefault !== $currencyId) {
            $multyCurrencyObservation = (JWTAuth::user()->config->firstWhere('Nombre', 'ObservacionesPresupuestoMultiMoneda')?->Valor ?? '');
            $multyCurrencyObservation = substr($multyCurrencyObservation, 0,500);

            $observationMessage = str_contains(($observation ?? ''), ($multyCurrencyObservation ?? ''))
                                ? $observation
                                : trim(($multyCurrencyObservation ?? '') . PHP_EOL . ($observation ?? ''));
        } else {
            $observationMessage = $observation;
        }

        if (empty($observationMessage)) return '';

        //Pone el monto numerico del presupuesto
        if(strpos($observationMessage, '<montopresupuesto>')) $montopresupuesto = $ImporteTotalNeto;

        //Agrega el monto en la moneda secundaria
        if(strpos($observationMessage, '<montofc_sec>') && ($currencyUserDefault != $currencyBudgetDefault))
                $montofc = $ImporteTotalNeto * $TipoDeCambio;

        //Agrega el valor del tipo de cambio que se puso en el presupuesto
        if(strpos($observationMessage, '<tipodecambio>')) $tipodecambioObs = $TipoDeCambio;

        // Reemplazo de los marcadores de la observacion
        $observation = str_replace(
                ['<montopresupuesto>', '<montofc_sec>', '<tipodecambio>'],
                [$montopresupuesto ?? 0, $montofc ?? 0, $tipodecambioObs ?? 0],
                $observationMessage
        );

        return substr($observation, 0,500);
   }

    /**
     * Procesa una imagen local: obtiene dimensiones reales, redimensiona si supera los límites
     * manteniendo aspect-ratio y devuelve array con 'base64', 'width', 'height'.
     */
    private function processLogoBase64($filePath, int $maxWidth = 180, int $maxHeight = 35) : array {
        if (empty($filePath)) {
            return ['base64' => '', 'width' => 0, 'height' => 0];
        }

        $raw = $this->getFileContentAndMime($filePath);
        if (empty($raw['content'])) {
            return ['base64' => '', 'width' => 0, 'height' => 0];
        }

        $info = @getimagesizefromstring($raw['content']);
        if ($info === false) {
            return ['base64' => '', 'width' => 0, 'height' => 0];
        }

        [$origW, $origH] = [$info[0], $info[1]];
        $mime = $raw['mime'] ?? ($info['mime'] ?? 'image/png');

        // No redimensionar si ya está dentro de límites
        $ratio = min($maxWidth / $origW, $maxHeight / $origH, 1);
        $newW = (int) max(1, round($origW * $ratio));
        $newH = (int) max(1, round($origH * $ratio));

        // Si no necesita redimensionar devolvemos original
        if ($ratio === 1) {
            return ['base64' => 'data:' . $mime . ';base64,' . base64_encode($raw['content']), 'width' => $origW, 'height' => $origH];
        }

        $src = @imagecreatefromstring($raw['content']);
        if ($src === false) {
            return ['base64' => 'data:' . $mime . ';base64,' . base64_encode($raw['content']), 'width' => $origW, 'height' => $origH];
        }

        $dst = imagecreatetruecolor($newW, $newH);

        // Manejo transparencia para PNG/GIF
        if (in_array($mime, ['image/png', 'image/x-png'])) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        } elseif ($mime === 'image/gif') {
            $tr_index = imagecolortransparent($src);
            if ($tr_index >= 0) {
                $tr_color = imagecolorsforindex($src, $tr_index);
                $tr_index_dst = imagecolorallocate($dst, $tr_color['red'], $tr_color['green'], $tr_color['blue']);
                imagefill($dst, 0, 0, $tr_index_dst);
                imagecolortransparent($dst, $tr_index_dst);
            }
        } else {
            // fondo blanco para jpeg u otros
            $bg = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $bg);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        ob_start();
        if (in_array($mime, ['image/png', 'image/x-png'])) {
            imagepng($dst);
        } elseif ($mime === 'image/gif') {
            imagegif($dst);
        } else {
            imagejpeg($dst, null, 90);
        }
        $out = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return [
            'base64' => 'data:' . $mime . ';base64,' . base64_encode($out),
            'width' => $newW,
            'height' => $newH,
        ];
    }

    public function getFileContentAndMime($file): array
    {
        $isUrl = filter_var($file, FILTER_VALIDATE_URL) !== false;

        try {
            if ($isUrl) {
                $response = Http::timeout(5)->get($file);
                if (!$response->successful()) {
                    \Log::warning("getFileContentAndMime: HTTP request failed for {$file} status {$response->status()}");
                    return ['content' => null, 'mime' => null];
                }
                $content = $response->body();
                $contentType = $response->header('Content-Type');
                $mime = $contentType ? explode(';', $contentType)[0] : (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
            } else {
                if (!file_exists($file) || !is_readable($file)) {
                    \Log::warning("getFileContentAndMime: local file not found or unreadable: {$file}");
                    return ['content' => null, 'mime' => null];
                }
                $content = file_get_contents($file);
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
            }

            return ['content' => $content, 'mime' => $mime];
        } catch (\Throwable $e) {
            \Log::warning("getFileContentAndMime exception for {$file}: {$e->getMessage()}");
            return ['content' => null, 'mime' => null];
        }
    }
}
