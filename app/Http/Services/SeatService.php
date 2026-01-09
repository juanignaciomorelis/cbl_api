<?php

namespace App\Http\Services;

use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Models\AdditionalAccountPlanConfiguration;
use App\Models\CollectionModel;
use App\Models\Receipt;
use App\Models\Seat;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ReceiptDetailRepository;
use App\Repositories\Mssql\SeatRepository;
use DateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SeatService
{
    private const EXCLUDED_TAX_DESCRIPTION = 'RG 5329/2023';
    private const DIFFERENCE_THRESHOLD = 4;
    private const TOLERANCE = 0.01;


    public function __construct(
        private readonly SeatRepository $repository,
        private readonly ConceptsRepository $conceptsRepository,
    )
    {
    }

    /**
     * @throws \Throwable
     */
    public function addOrUpdateSaleEntry(Usuario $user, ?Receipt $receipt): array|null
    {
        if (!$user->isCorporatePlan()) {
            return null;
        }

        $user->load('configuracionplandecuentas');

        $receiptDetail = $receipt->receiptDetails()->with('conceptModel')->get();
        $receiptTaxes = $receipt->receiptTaxes()->get();
        $hasTo = !ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? 'D' : 'H';
        $haveTo = !ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? 'H' : 'D';

        $config = $user->configuracionplandecuentas;
        throw_if(empty($config), new ContabiliumException('CONFIG_ACCOUNT_PLAN_NOT_FOUND'));

        $userConfig = $user->config()->where('Nombre', 'ValuacionInventario')->value('Valor');
        $currencyId = $user->monedas()->where('PorDefecto', true)->value('IDMoneda');

        $payloadSeatDetail = [];

        if (!$receipt?->receiptDetails?->isNotEmpty()) {
            return null;
        }

        $seat = $this->repository->getByReceiptId($receipt->IDComprobante, $user->IDUsuario);

        if (!empty($seat) && !empty($seat->details)) {
            $seat->details()->delete();
        }

        $payloadSeat = $this->buildPayloadSeat($seat, $user, $receipt);

        $totalPerceptionIva = $receipt->PercepcionIVA > 0 ? ($receipt->PercepcionIVA * $receipt->ImporteTotalBruto) / 100 : 0;
        $totalIva = 0;
        foreach ($receiptDetail as $detail) {
            if ($detail->Iva > 0) {
                $quantity = floatval($detail->Cantidad);
                $subtotal = $detail->PrecioUnitario * $quantity;

                if ($detail->Bonificacion > 0) {
                    $subtotal = $subtotal - (($subtotal * $detail->Bonificacion) / 100);
                }

                $totalIva += ($subtotal * $detail->Iva) / 100;
            }
        }

        $totalIva = round($totalIva, 2);


        $totalTax = $receiptTaxes->filter(function ($tax) {
            return !str_contains($tax->Descripcion, self::EXCLUDED_TAX_DESCRIPTION);
        })->sum('Importe');

        if ($totalTax > 0) {
            $totalIva -= $totalTax;
        }

        $totalPerceptionIIBB = 0;

        if (!empty($receipt->PercepcionIIBB) && $receipt->PercepcionIIBB > 0) {
            $totalPerceptionIIBB = ($receipt->PercepcionIIBB * $receipt->ImporteTotalBruto) / 100;

            if (!empty($receipt->IDJurisdiccion)) {
                $configAdditionalAccountPlan = AdditionalAccountPlanConfiguration::getByJurisdictionId($receipt->IDJurisdiccion);

                if (!empty($configAdditionalAccountPlan)) {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $totalPerceptionIIBB,
                        $configAdditionalAccountPlan->IDPlanDeCuenta,
                        $haveTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );
                } else {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $totalPerceptionIIBB,
                        $config->IDCtaIIBB,
                        $haveTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );
                }
            } else {
                $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                    $totalPerceptionIIBB,
                    $config->IDCtaIIBB,
                    $haveTo,
                    $receipt->IDMoneda,
                    $currencyId,
                    $receipt->TipoDeCambio
                );
            }

            $totalIva -= $totalPerceptionIIBB;
        }

        if ($totalIva > 0) {
            $totalPerceptionRG5329 = $this->calculatePerceptionIvaRG5329($receiptDetail);

            $taxRG5329 = $receiptTaxes->filter(function ($tax) {
                return str_contains($tax->Descripcion, self::EXCLUDED_TAX_DESCRIPTION) && in_array($tax->Iva, [3.0, 1.5]);
            })->sum('Importe');

            if ($taxRG5329 > 0) {
                $totalPerceptionRG5329 += $taxRG5329;
            }

            if (($receipt->AplicaPercepcionRG5329 || $taxRG5329 > 0) && $totalPerceptionRG5329 > 0) {
                $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                    $totalPerceptionRG5329,
                    $config->IDCtaPercepcionIVA,
                    $haveTo,
                    $receipt->IDMoneda,
                    $currencyId,
                    $receipt->TipoDeCambio
                );

                $totalIvaDebitTax = $totalIva - $totalPerceptionRG5329;

                $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                    $totalIvaDebitTax,
                    $config->IDCtaIVADebitoFiscal,
                    $haveTo,
                    $receipt->IDMoneda,
                    $currencyId,
                    $receipt->TipoDeCambio
                );
            } else {
                $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                    $totalIva,
                    $config->IDCtaIVADebitoFiscal,
                    $haveTo,
                    $receipt->IDMoneda,
                    $currencyId,
                    $receipt->TipoDeCambio
                );
            }
        }

        if ($totalTax > 0) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                $totalTax,
                $config->IDCtaImpInternos,
                $haveTo,
                $receipt->IDMoneda,
                $currencyId,
                $receipt->TipoDeCambio
            );
        }

        $totalNotTaxes = 0;

        if ($totalPerceptionIva > 0) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                $totalPerceptionIva,
                $config->IDCtaPercepcionIVA,
                $haveTo,
                $receipt->IDMoneda,
                $currencyId,
                $receipt->TipoDeCambio
            );
        }

        if ($receipt->ImporteNoGrabado > 0) {
            $totalNotTaxes = $receipt->ImporteNoGrabado;
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                $totalNotTaxes,
                $config->IDCtaConceptosNoGravadosxVentas,
                $haveTo,
                $receipt->IDMoneda,
                $currencyId,
                $receipt->TipoDeCambio
            );
        }

        $totalAmounts = 0;
        $cmv = 0;
        $listCMV = [];

        $groupedDetails = $receiptDetail->filter(function ($detail) {
            return !is_null($detail->IDPlanDeCuenta);
        })->groupBy('IDPlanDeCuenta');

        foreach ($groupedDetails as $item) {
            $itemCMV = 0;
            $accountPlanId = $item->first()->IDPlanDeCuenta;
            $amount = 0;

            $details = $receiptDetail->filter(function ($detail) use ($accountPlanId) {
                return $detail->IDPlanDeCuenta == $accountPlanId;
            });

            foreach ($details as $detail) {
                $amountItem = $detail->PrecioUnitario;
                $quantity = floatval($detail->Cantidad);

                if ($detail->Bonificacion > 0) {
                    $amountItem = $amountItem - (($amountItem * $detail->Bonificacion) / 100);
                }

                $amountItem *= $quantity;
                $amount += $amountItem;

                if (!empty($detail->conceptModel) && $detail->conceptModel->Tipo != "S") {
                    $merchandiseId = $detail->conceptModel->IDPlanDeCuentaMercaderia ?? $config->IDCtaMercaderia;

                    if ($detail->conceptModel->Tipo == "P") {
                        if (empty($userConfig) || $userConfig == 1) {
                            $priceMediumWeighted = $this->getWeightedAveragePrice($detail->IDConcepto, $receipt->FechaAlta);
                            $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceMediumWeighted * $quantity, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                            $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceMediumWeighted * $quantity;
                        } else {
                            $priceFIFOLIFO = $this->getFIFOLIFOPrice($detail, $receipt->FechaAlta, $user->IDUsuario, $this->getValuationInventory($userConfig));
                            $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceFIFOLIFO, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                            $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceFIFOLIFO;
                        }
                    } elseif ($detail->conceptModel->Tipo == "C") {
                        if (empty($userConfig) || $userConfig == 1) {
                            $priceMediumWeighted = $this->getWeightedAveragePriceCombo($detail->IDConcepto, $receipt->FechaAlta);
                            $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceMediumWeighted * $quantity, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                            $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceMediumWeighted * $quantity;
                        } else {
                            $priceFIFOLIFO = $this->getFIFOLIFOPriceCombo($detail, $receipt->FechaAlta, $user->IDUsuario, $this->getValuationInventory($userConfig));
                            $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceFIFOLIFO, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                            $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceFIFOLIFO;
                        }
                    }

                    $cmv += $itemCMV;
                    if (!empty($listCMV[$merchandiseId])) {
                        $listCMV[$merchandiseId] += $itemCMV;
                    } else {
                        $listCMV[$merchandiseId] = $itemCMV;
                    }
                }

            }

            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                $amount,
                $accountPlanId,
                $haveTo,
                $receipt->IDMoneda,
                $currencyId,
                $receipt->TipoDeCambio
            );

            $totalAmounts += $amount;
        }

        if ($cmv > 0 && !empty($listCMV)) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                $cmv,
                $config->IDCtaCMV,
                $hasTo,
                $receipt->IDMoneda,
                $currencyId,
                $receipt->TipoDeCambio
            );
            foreach ($listCMV as $key => $value) {
                $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                    $value,
                    $key,
                    $haveTo,
                    $receipt->IDMoneda,
                    $currencyId,
                    $receipt->TipoDeCambio
                );
            }
        }

        $totalDebit = $totalAmounts + $totalIva + $totalTax + $totalPerceptionIva + $totalPerceptionIIBB + $totalNotTaxes;
        $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
            $totalDebit,
            $config->IDCtaDeudoresPorVentas,
            $hasTo,
            $receipt->IDMoneda,
            $currencyId,
            $receipt->TipoDeCambio
        );

        if (!$this->validateDoubleEntry($payloadSeatDetail)) {
            return [
                'errors' => [
                    'code' => 'DOUBLE_ENTRY_ERROR',
                    'message' => 'Error en la validación de asientos contables',
                ]
            ];
            //throw new ContabiliumException('DOUBLE_ENTRY_ERROR');
        }

        $seatId = $this->handleSeatTransaction(
            $seat,
            $payloadSeat,
            $payloadSeatDetail,
            'storeSeat_invoice_code_error',
            function () use ($receipt, $config) {
                resolve(ReceiptDetailRepository::class)
                    ->updateReceiptDetailsAccountPlan($receipt->IDComprobante, $config->CtasFiltroVentas);
            }
        );

        return [
            'type' => 'invoice',
            'seatId' => $seatId,
            'success' => true,
            'message' => 'Asiento contable creado/actualizado exitosamente.'
        ];
    }

    /**
     * @throws ContabiliumException
     * @throws \Throwable
     */
    public function addCollectionEntryUnified(Usuario $user, ?CollectionModel $collectionModel, bool $isCreditNote = false): ?array
    {
        if (!$user->isCorporatePlan()) {
            return null;
        }

        $currencyId = $user->monedas()->where('PorDefecto', true)->value('IDMoneda');
        $seat = $this->repository->getByCollectionId($collectionModel->IDCobranza, $user->IDUsuario);
        $collectionDetails = $collectionModel->collectionDetails;
        $collectionPaymentMethod = $collectionModel->collectionPaymentMethod;
        $collectionWithholdings = $collectionModel->collectionWithholdings;
        $config = $user->configuracionplandecuentas;
        $payloadSeatDetail = [];
        $seatType = $isCreditNote ? 'H' : 'D';
        $multiplier = $isCreditNote ? -1 : 1;

        if (!empty($seat) && !empty($seat->details)) {
            $seat->details()->delete();
        }

        $payloadSeat = $this->buildPayloadSeat($seat, $user, $collectionModel, $collectionDetails);
        $accountPlanId = null;

        foreach ($collectionPaymentMethod as $paymentMethod) {
            $paymentMethodName = strtolower($paymentMethod->FormaDePago);
            $paymentAmount = $paymentMethod->Importe * $multiplier;

            if (in_array($paymentMethodName, ['depósito', 'débito', 'transferencia', 'mercado pago', 'payu'])) {
                $bankPlan = $paymentMethod->bank?->bankAccountPlan;
                if (!empty($bankPlan)) {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $bankPlan->IDPlanDeCuenta, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                    $accountPlanId = $bankPlan->IDPlanDeCuenta;
                } else {
                    throw new ContabiliumException('BANK_ACCOUNT_NOT_CREATED');
                }
            } elseif ($paymentMethodName == 'cheque') {
                $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $config->IDCtaValoresADepositar, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                $accountPlanId = $config->IDCtaValoresADepositar;
            } elseif ($paymentMethodName == 'efectivo') {
                $planBox = $paymentMethod->box?->cajaplandecuenta;
                if (!empty($planBox)) {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $planBox->IDPlanDeCuenta, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                    $accountPlanId = $planBox->IDPlanDeCuenta;
                } else {
                    throw new ContabiliumException('BOX_ACCOUNT_NOT_CREATED');
                }
            }
        }

        $IIBBAmountGlobal = 0;

        foreach ($collectionWithholdings as $withholding) {
            $paymentAmount = $withholding->Importe * $multiplier;

            switch ($withholding->Tipo) {
                case "Ganancias":
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $config->IDCtaRetGananciasSufrida, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                    break;
                case "IIBB":
                    if (!empty($withholding->IDJurisdiccion)) {
                        $configAdditionalAccountPlan = AdditionalAccountPlanConfiguration::getByJurisdictionId($withholding->IDJurisdiccion, 'Retenciones_IIBB_Sufridas');
                        if (!empty($configAdditionalAccountPlan)) {
                            $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $configAdditionalAccountPlan->IDPlanDeCuenta, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                        } else {
                            $IIBBAmountGlobal += $withholding->Importe;
                        }
                    } else {
                        $IIBBAmountGlobal += $withholding->Importe;
                    }
                    break;
                case "IVA":
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $config->IDCtaRetIVASufrida, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                    break;
                case "SUSS":
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $config->IDCtaRetSUSSSufrida, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                    break;
                default:
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail($paymentAmount, $config->IDCtaRetSegHigiene, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
                    break;
            }
        }

        if ($IIBBAmountGlobal > 0) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail($IIBBAmountGlobal * -1, $config->IDCtaRetIIBBSufrida, $seatType, $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
        }

        $totalOnAccount = $collectionDetails->filter(fn($detail) => is_null($detail->IDComprobante))->sum('Importe');
        $total = 0;
        $totalDiffChange = 0;
        $totalDiffChangeNegative = 0;

        foreach ($collectionDetails as $detail) {
            $total += $detail->Importe;
            if ($isCreditNote) {
                if (!empty($detail->receipt) && $detail->receipt->IDMoneda != $currencyId && $detail->DifTipoDeCambio > 0) {
                    if ($collectionModel->IDMoneda == $currencyId) {
                        $total -= $detail->DifTipoDeCambio;
                    } else {
                        $total -= $detail->DifTipoDeCambio / $collectionModel->TipoDeCambio;
                    }
                } elseif (!empty($detail->receipt) && $detail->receipt->IDMoneda != $currencyId && $detail->DifTipoDeCambio < 0) {
                    if ($collectionModel->IDMoneda == $currencyId) {
                        $total += $detail->DifTipoDeCambio * $multiplier;
                    } else {
                        $total += ($detail->DifTipoDeCambio * $multiplier) / $collectionModel->TipoDeCambio;
                    }
                }
            } else {
                if (!empty($detail->receipt) && $detail->receipt->IDMoneda != $currencyId && $detail->DifTipoDeCambio > 0) {
                    if ($collectionModel->IDMoneda == $currencyId) {
                        $total -= $detail->DifTipoDeCambio;
                    } else {
                        $total -= $detail->DifTipoDeCambio / $collectionModel->TipoDeCambio;
                    }
                    $totalDiffChange += $detail->DifTipoDeCambio;
                } elseif (!empty($detail->receipt) && $detail->receipt->IDMoneda != $currencyId && $detail->DifTipoDeCambio < 0) {
                    if ($collectionModel->IDMoneda == $currencyId) {
                        $total += $detail->DifTipoDeCambio * -1;
                    } else {
                        $total += ($detail->DifTipoDeCambio * -1) / $collectionModel->TipoDeCambio;
                    }
                    $totalDiffChangeNegative += $detail->DifTipoDeCambio * -1;
                }
            }
        }

        $total -= $totalOnAccount;

        if (($isCreditNote && $total < 0) || (!$isCreditNote && $total > 0)) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail($total * $multiplier, $config->IDCtaDeudoresPorVentas, $isCreditNote ? 'D' : 'H', $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
        }

        if (!$isCreditNote && $totalOnAccount > 0) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail($totalOnAccount, $config->IDCtaAnticipoCliente, 'H', $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
        }

        if (!$isCreditNote && $totalDiffChange > 0) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail($totalDiffChange, $config->IDDifTipoDeCambio, 'H', $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
        }

        if (!$isCreditNote && $totalDiffChangeNegative > 0) {
            $payloadSeatDetail[] = $this->buildPayloadSeatDetail($totalDiffChangeNegative, $config->IDDifTipoDeCambio, 'D', $collectionModel->IDMoneda, $currencyId, $collectionModel->TipoDeCambio);
        }

        $response = $this->handleDoubleEntryValidation($payloadSeatDetail, $collectionModel, $currencyId, $accountPlanId);

        if (!empty($response)) {
            return $response;
        }

        $seatId = $this->handleSeatTransaction($seat, $payloadSeat, $payloadSeatDetail, 'storeSeat_collection_code_error');

        return [
            'type' => 'collection',
            'seatId' => $seatId,
            'success' => true,
            'message' => 'Asiento contable creado/actualizado exitosamente.',
        ];
    }

    private function buildPayloadSeat(?Seat $seat, Usuario $user, Receipt|CollectionModel|null $model, $details = null): array
    {
        $payload = match (true) {
            $model instanceof Receipt => $this->buildPayloadForReceipt($seat, $model),
            $model instanceof CollectionModel => $this->buildPayloadForCollection($seat, $model, $details),
            default => [],
        };

        $payload['TipoDeCambio'] = ($model && $model->TipoDeCambio > 1) ? $model->TipoDeCambio : 1;

        return [
            ...$this->buildDefaultPayload($user),
            ...$payload,
        ];
    }

    private function buildDefaultPayload(Usuario $user): array
    {
        return [
            'IDUsuario' => $user->IDUsuario,
            'EsAsientoCierre' => false,
            'EsAsientoInicio' => false,
            'EsManual' => false,
            'FechaAlta' => now(),
        ];
    }

    private function buildPayloadForReceipt(?Seat $seat, Receipt $receipt): array
    {
        $data = [];
        if (empty($seat)) {
            $formattedPoint = str_pad($receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);

            $data['IDComprobante'] = $receipt->IDComprobante;
            $data['Leyenda'] = 'Venta - Factura ' . $receipt->Tipo . ' ' . $formattedPoint . '-' . $receipt->Numero;
        }

        $data['Fecha'] = $receipt->FechaComprobante;

        return $data;
    }

    private function buildPayloadForCollection(?Seat $seat, CollectionModel $collection, $details): array
    {
        $data = [];

        if (empty($seat)) {
            $receipts = $details->map(fn($detail) => $this->formatReceiptLegend($detail));

            $legend = "Cobranza de los comprobantes: " . implode(', ', $receipts->toArray());
            if (strlen($legend) > 150) {
                $legend = "Cobranza de " . count($details) . " comprobantes";
            }

            $data['IDCobranza'] = $collection->IDCobranza;
            $data['Leyenda'] = $legend;
        }
        $data['Fecha'] = $collection->FechaCobranza;

        return $data;
    }

    private function formatReceiptLegend($detail): string
    {
        if (!empty($detail->receipt)) {
            $formattedPoint = str_pad($detail->receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);
            return $detail->receipt->Tipo . ' ' . $formattedPoint . '-' . $detail->receipt->Numero;
        }
        return "Cobranza a cuenta";
    }

    private function buildPayloadSeatDetail(
        float  $amount,
        int    $accountId,
        string $seatType,
        int    $currencyId,
        int    $defaultCurrencyId,
        float  $exchangeRate,
        ?int   $categoryId = null
    ): array
    {
        return [
            "TipoDeAsiento" => $seatType,
            "IDPlanDeCuenta" => $accountId,
            "IDCategoria" => $categoryId,
            "Importe" => $this->calculateAmount($amount, $currencyId, $defaultCurrencyId, $exchangeRate),
        ];
    }

    private function calculateAmount(float $amount, int $currencyId, int $defaultCurrencyId, float $exchangeRate): float
    {
        if ($defaultCurrencyId != $currencyId && $exchangeRate > 0) {

            if ($defaultCurrencyId < $currencyId) {
                return round($amount * $exchangeRate, 2);
            }

            return round($amount, 2) / $exchangeRate;
        }

        return $amount;
    }

    private function calculatePerceptionIvaRG5329($receiptDetails): float
    {
        $totalRate1_5 = 0;
        $totalRate3 = 0;
        $minimumPerception = config('general.perception_iva_rg5329_min');

        foreach ($receiptDetails as $detail) {
            if (!empty($detail->conceptModel) && $detail->conceptModel->AplicaRG5329) {
                $subtotal = $this->calculateSubTotal($detail);
                if ($detail->Iva == 10.5) {
                    $totalRate1_5 += $subtotal;
                } elseif ($detail->Iva == 21) {
                    $totalRate3 += $subtotal;
                }
            }
        }

        $totalRate1_5 = $totalRate1_5 * 1.5 / 100;
        $totalRate3 = $totalRate3 * 3 / 100;

        $totalPerceptions = $totalRate1_5 + $totalRate3;

        return $totalPerceptions > $minimumPerception ? $totalPerceptions : 0;
    }

    private function calculateSubTotal($detail): float
    {
        $cantidad = floatval($detail->Cantidad);
        $baseAmount = $detail->PrecioUnitario * $cantidad;
        return $detail->Bonificacion > 0
            ? $baseAmount - ($baseAmount * $detail->Bonificacion / 100)
            : $baseAmount;
    }

    private function getValueAccordingCurrencyProductORpt(float $amount, float $exchangeRate, int $currencyIdRequired, int $currencyIdAx, int $defaultCurrencyId): float
    {
        if ($currencyIdRequired == $currencyIdAx) {
            return $amount;
        } else {
            if ($currencyIdAx == $defaultCurrencyId) {
                return $amount / $exchangeRate;
            }
            return $amount * $exchangeRate;
        }
    }

    private function getFIFOLIFOPrice($item, string $dateCreated, int $userId, string $inventoryValuationMethod): float
    {
        return $this->conceptsRepository->executeFIFOorLIFOQuery('ObtenerPrecioFIFOLIFO', $item, $dateCreated, $userId, $inventoryValuationMethod);
    }

    private function getFIFOLIFOPriceCombo($item, string $dateCreated, int $userId, string $inventoryValuationMethod): float
    {
        return $this->conceptsRepository->executeFIFOorLIFOQuery('ObtenerPrecioFIFOLIFOCombo', $item, $dateCreated, $userId, $inventoryValuationMethod);
    }

    public function getWeightedAveragePrice(int $conceptId, DateTime $date): float
    {
        return $this->conceptsRepository->getWeightedPrice('dbo.ObtenerPrecioMedioPonderado', $conceptId, $date);
    }

    public function getWeightedAveragePriceCombo(int $conceptId, DateTime $date): float
    {
        return $this->conceptsRepository->getWeightedPrice('dbo.ObtenerPrecioMedioPonderadoCombo', $conceptId, $date);
    }

    private function getValuationInventory($userConfig): string
    {
        return match ((int)$userConfig) {
            2 => 'FIFO',
            3 => 'LIFO',
            default => 'PPP',
        };
    }

    private function validateDoubleEntry(array $payloadSeatDetail): bool
    {
        $totalDebit = $this->calculateTotal($payloadSeatDetail, 'D');
        $totalCredit = $this->calculateTotal($payloadSeatDetail, 'H');

        if ($totalDebit == $totalCredit) {
            return true;
        }

        $absoluteDifference = abs($totalDebit - $totalCredit);

        if ((int)$absoluteDifference >= self::DIFFERENCE_THRESHOLD) {
            return false;
        }

        $this->adjustImbalance($payloadSeatDetail, $totalDebit, $totalCredit);

        $totalDebit = $this->calculateTotal($payloadSeatDetail, 'D');
        $totalCredit = $this->calculateTotal($payloadSeatDetail, 'H');

        return abs($totalDebit - $totalCredit) < self::TOLERANCE;
    }

    private function calculateTotal(array $details, string $type): float
    {
        return collect($details)
            ->where('TipoDeAsiento', $type)
            ->sum('Importe');
    }

    private function adjustImbalance(array &$details, float $debit, float $credit): void
    {
        $difference = $credit - $debit;

        $updateType = $difference > 0 ? 'D' : 'H';

        foreach ($details as &$detail) {
            if ($detail['TipoDeAsiento'] === $updateType) {
                $detail['Importe'] += abs($difference);
                break;
            }
        }
    }

    private function adjustDifferenceToSeatItem(array &$payloadSeatDetail, int $accountPlanId): void
    {
        $difference = $this->calculateTotal($payloadSeatDetail, 'D') - $this->calculateTotal($payloadSeatDetail, 'H');
        $absoluteDifference = abs($difference);

        if ($absoluteDifference > self::TOLERANCE) {
            return;
        }

        foreach ($payloadSeatDetail as &$seatDetail) {
            if ($seatDetail['IDPlanDeCuenta'] === $accountPlanId) {
                $this->applyAdjustment($seatDetail, $difference, $absoluteDifference);
                break;
            }
        }
    }

    private function applyAdjustment(array &$seatDetail, float $difference, float $absoluteDifference): void
    {
        $isDebit = $seatDetail['TipoDeAsiento'] === 'D';

        if ($isDebit) {
            $seatDetail['Importe'] += ($difference > 0) ? -$absoluteDifference : $absoluteDifference;
        } else {
            $seatDetail['Importe'] += ($difference > 0) ? $absoluteDifference : -$absoluteDifference;
        }
    }


    /**
     * Handles the seat transaction, including creation or update of the seat and its associated details.
     * Ensures database transaction integrity and proper error logging.
     *
     * @param Seat|null $seat The seat being created or updated, or null if creating a new one.
     * @param array $payloadSeat The payload data for the seat.
     * @param array $payloadSeatDetail The details payload for the seat.
     * @param string $errorLogMessage The message to log in case of an error.
     * @param \Closure|null $closure An optional closure to execute additional logic within the transaction.
     * @return ?Seat The created or updated seat instance.
     * @throws \Throwable
     */
    private function handleSeatTransaction(?Seat $seat, array $payloadSeat, array $payloadSeatDetail, string $errorLogMessage, \Closure $closure = null): ?int
    {
        $conn = DB::connection(JWTAuth::country());
        $conn->beginTransaction();

        try {
            $closure && $closure();
            $seat = $this->repository->createOrUpdateSeat($seat, $payloadSeat);
            $seat->details()->createMany($payloadSeatDetail);
            $conn->commit();
            return $seat->IDAsiento;
        } catch (\Throwable $e) {
            $conn->rollBack();
            Log::error($errorLogMessage, [$e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Validates the double entry and attempts to adjust differences if needed.
     *
     * @param array $payloadSeatDetail
     * @param CollectionModel $collectionModel
     * @param int $currencyId
     * @param int $accountPlanId
     * @return array|null
     */
    private function handleDoubleEntryValidation(array &$payloadSeatDetail, CollectionModel $collectionModel, int $currencyId, int $accountPlanId): ?array
    {
        if (!$this->validateDoubleEntry($payloadSeatDetail)) {
            if ((int)$collectionModel->IDMoneda != $currencyId) {
                $this->adjustDifferenceToSeatItem($payloadSeatDetail, $accountPlanId);

                if (!$this->validateDoubleEntry($payloadSeatDetail)) {
                    return [
                        'errors' => [
                            'code' => 'DOUBLE_ENTRY_ERROR',
                            'message' => 'Invoice generated correctly, but the accounting entries associated with this collection could not be saved since the Debit and Credit do not match',
                        ],
                    ];
                    //throw new ContabiliumException('ACCOUNTING_SEATS_NOT_SAVED');
                }
            } else {
                return [
                    'errors' => [
                        'code' => 'ACCOUNTING_SEATS_NOT_SAVED',
                        'message' => 'Collection successfully generated, but the accounting entries associated with this receipt could not be saved as Debit and Credit do not match.',
                    ],
                ];
                //throw new ContabiliumException('ACCOUNTING_SEATS_NOT_SAVED');
            }
        }

        return null;
    }
}
