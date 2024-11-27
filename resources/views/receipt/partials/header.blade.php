<table class="headerTable border">
    <tr class="noSpacing">
        <td class="noSpacing">
            <table>
                <tr class="headerTableRow topHeaderTable">
                    <td>
                        <table>
                            <tr>
                                <td>
                                    @if($logo)
                                        <img width="180" height="35" src="{{ $logo }}" alt="logo"/>
                                    @else
                                        <div style="height: 35px;"></div>
                                    @endif
                                    <p>{{ $receipt->user->RazonSocial ?? '' }}</p>
                                    <p>{{ $receipt->user->Domicilio ?? '' }}</p>
                                    <p>{{ $receipt->user->city?->Nombre ?? '' }} {{ $receipt->user->province?->Nombre }}</p>
                                    <p>Tel.: {{ $receipt->user->Telefono ?? '' }}</p>
                                    <p>{{ \App\Enums\VatConditionEnum::get($receipt->user->CondicionIva) ?? '' }}</p>
                                </td>
                                <td style="vertical-align: top; text-align: center">
                                    <table class="codeCell" style="width: 45%; text-align: center; margin: auto;">
                                        <tr>
                                            <td style="font-size: 32px; line-height: 1; text-align: center">{{ substr($receipt->Tipo, -1) }}</td>
                                        </tr>
                                        <tr>
                                            <td style="text-align: center; line-height: 1;">Cod. {{ \App\Enums\InvoiceCodeEnum::getCode($receipt->Tipo, $isMiPyme) }}</td>
                                        </tr>
                                    </table>
                                </td>
                                <td style="text-align: right; padding-right: 5px; line-height: 1.5; width: 40%">
                                    <p class="receipt-title">{{ strtoupper($receiptName) }}</p>
                                    <p class="smallFont">Original</p>
                                    <p class="receipt-number">Nº: {{ $receipt->salePoint->Punto }}-{{ $receipt->Numero }}</p>
                                    <p class="receipt-date">Fecha: {{ $receipt->FechaComprobante->format('d/m/Y') }}</p>
                                    <p class="receipt-expiration-date">
                                        Vencimiento: {{ $receipt->FechaVencimiento->format('d/m/Y') }}</p>
                                    <p class="receipt-document-type">CUIT: {{ $receipt->user->CUIT ?? '' }}</p>
                                    <p>Ingresos brutos: {{ '-' }}</p>
                                    <p>Inicio de actividades: {{ date('d/m/Y', strtotime($receipt->user->FechaInicioActividades)) }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<!-- Person -->
<table class="infoTable middleBorder">
    <tr>
        <td class="infoTableData" colspan="2">Razón social: {{ $receipt->person->RazonSocial ?? '' }}</td>
    </tr>
    <tr>
        <td class="infoTableData" colspan="2">
            Domicilio: {{ $receipt->person->Domicilio ?? '' }} {{ $receipt->person->PisoDepto ?? '' }}
            Tel: {{ $receipt->person->Telefono ?? '' }}
        </td>
    </tr>
    <tr>
        <td class="infoTableData" width="320">
            Ubicación: {{ $receipt->person->province?->Nombre ?? '' }} {{ $receipt->person->city?->Nombre ?? '' }}</td>
        <td class="infoTableData">{{ $receipt->person->TipoDocumento ?? '' }}:
            {{ $receipt->person->TipoDocumento == 'CUIT' && $receipt->person->NroDocumento ? str_replace('-', '', $receipt->person->NroDocumento) : $receipt->person->NroDocumento }}
        </td>
    </tr>
    <tr>
        <td>Condición de venta: {{ $receipt->saleCondition?->Nombre ?? '' }}</td>
        <td>Condición de
            IVA: {{ \App\Enums\VatConditionEnum::get($receipt->person->CondicionIva) ?? '' }}</td>
    </tr>
</table>
