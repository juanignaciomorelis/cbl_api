<footer>
    <table class="footer-table">
        <tr>
            <td class="footer-content">
                <table class="footer-table">
                    <tr class="no-spacing">
                        <td class="footer-left">
                            <p>
                                Son {{ $receipt->currency->currencybase->Descripcion }} {{ $toText }}
                            </p>
                            <p class="footer-left footer-left-small">
                                @if($receipt->ObservacionesAfip)
                                    Observacion | {{ $receipt->ObservacionesAfip }}
                                @endif
                            </p>
                        </td>
                        <td class="footer-right">
                            @if(\App\Enums\ReceiptTypeEnum::FCC->equals($receipt->Tipo))
                                <p>Bonificación: {{ number_format($factory->getTotalBonuses(), $decimals, ',', '.') }}</p>
                                <p>Importe Neto Gravado: {{ number_format($factory->getSubtotal(), $decimals, ',', '.') }}</p>
                                @foreach($factory->getVatTotals() as $vat => $totalVat)
                                    <p>Iva {{ $vat }}%: {{ number_format($totalVat, $decimals, ',', '.') }}</p>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="@if(count($factory->getVatTotals()) < 2) footer-content @endif">
                <table class="footer-table">
                    <tr>
                        <td class="footer-vat">
                            {{--<img src="{{ $qr }}" alt="QR Code" width="70" height="70" style="display: block; margin: auto;" />--}}
                        </td>
                        <td class="footer-vat-info">
                            <p>CAE: {{ $receipt->CAE }}</p>
                            <p>Vencimiento CAE: {{ $receipt->FechaCAE?->format('d/m/Y') ?? '' }}</p>
                        </td>
                        <td class="footer-page-info">
                            Pag: {{ $page }} de {{ $totalPages }}
                        </td>
                        <td class="footer-total">
                            <p class="receipt-number">Importe Total: {{ $receipt->currency->currencybase->CodigoMoneda }} {{ number_format($total, $decimals, ',', '.') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr class="no-spacing">
            <td class="footer-logo">
                <img width="65" height="15" src="{{ $logoFooter }}" alt="footer 1" />
            </td>
        </tr>
    </table>
</footer>
